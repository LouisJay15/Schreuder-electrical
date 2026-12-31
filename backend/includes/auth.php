<?php
declare(strict_types=1);

const OTP_TRIES = 5;

function audit(string $action, string $outcome, string $target = '', ?int $actor = null): void
{
    q('INSERT INTO audit_log (actor_id, action, target, outcome, ip, user_agent) VALUES (?, ?, ?, ?, ?, ?)', [
        $actor ?? ($_SESSION['uid'] ?? null), $action, mb_substr($target, 0, 80), $outcome,
        PHP_SAPI === 'cli' ? 'cli' : client_ip(), mb_substr(mb_scrub($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 200),
    ]);
}

/** The signed-in person, re-read from the database on every request. Nothing the browser sends is trusted. */
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;
    if (!session_exists()) {
        return null;
    }
    open_session();
    if (empty($_SESSION['uid'])) {
        return null;
    }
    $row = q('SELECT id, full_name, email, company, role, status, session_version, totp_secret IS NOT NULL AS has_totp FROM users WHERE id = ?', [$_SESSION['uid']])->fetch();
    if (!$row || $row['status'] !== 'active' || (int) $row['session_version'] !== $_SESSION['version']) {
        reset_session();
        return null;
    }
    return $user = $row;
}

function require_login(): array
{
    private_page();
    $user = current_user();
    if (!$user) {
        redirect('/login?next=' . rawurlencode(strtok($_SERVER['REQUEST_URI'] ?? '', '?')));
    }
    return $user;
}

/** Admin role from the database AND an authenticator-app code in this session. */
function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        audit('admin_access', 'blocked', strtok($_SERVER['REQUEST_URI'] ?? '', '?'));
        stop_with(403, 'No access', 'Your account does not have access to this page.');
    }
    if (($_SESSION['mfa'] ?? '') !== 'totp') {
        redirect('/admin/two-factor');
    }
    return $user;
}

/** Ask for the password again before anything that cannot be undone or that hands over data. */
function password_confirmed(int $userId): bool
{
    enforce_limit('reauth', (string) $userId);
    $hash = (string) q('SELECT password_hash FROM users WHERE id = ?', [$userId])->fetchColumn();
    $ok = password_verify(password_input('current_password'), $hash);
    if (!$ok) {
        audit('reauth', 'failure');
    }
    return $ok;
}

function sign_in(array $user, string $mfa): void
{
    reset_session();
    $_SESSION['uid'] = (int) $user['id'];
    $_SESSION['version'] = (int) $user['session_version'];
    $_SESSION['mfa'] = $mfa;
    audit('login', 'success', $mfa);
}

/** Signs out every device, then keeps this one signed in. */
function revoke_other_sessions(int $userId): void
{
    q('UPDATE users SET session_version = session_version + 1 WHERE id = ?', [$userId]);
    if (($_SESSION['uid'] ?? 0) === $userId) {
        $_SESSION['version'] = (int) q('SELECT session_version FROM users WHERE id = ?', [$userId])->fetchColumn();
        session_regenerate_id(true);
    }
}

function set_password(int $userId, string $password): void
{
    q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $userId]);
    q('UPDATE password_resets SET consumed_at = NOW() WHERE user_id = ? AND consumed_at IS NULL', [$userId]);
    q('UPDATE otp_codes SET consumed_at = NOW() WHERE user_id = ? AND consumed_at IS NULL', [$userId]);
    revoke_other_sessions($userId);
}

/** Holds "password was right, code still needed". User 0 means there is no such account, and looks identical. */
function start_code_step(int $userId, string $email, string $kind, string $next): void
{
    reset_session();
    $_SESSION['pending'] = ['uid' => $userId, 'email' => $email, 'kind' => $kind, 'next' => $next, 'until' => time() + 900];
}

function send_login_code(int $userId, string $email): bool
{
    q('UPDATE otp_codes SET consumed_at = NOW() WHERE user_id = ? AND consumed_at IS NULL', [$userId]);
    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    q('INSERT INTO otp_codes (user_id, code_hash, expires_at) VALUES (?, ?, NOW() + INTERVAL 10 MINUTE)', [$userId, private_hash("$userId:$code")]);
    return send_mail($email, 'Your Aloe Credit sign-in code', "Your sign-in code is $code\n\n"
        . "It works once and expires in 10 minutes. We will never phone or message you to ask for it.\n\n"
        . 'If you did not try to sign in, someone may know your password. Please change it.');
}

function login_code_ok(int $userId, string $code): bool
{
    $row = q('SELECT id, code_hash FROM otp_codes WHERE user_id = ? AND consumed_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 1', [$userId])->fetch();
    if (!$row) {
        return false;
    }
    // Conditional updates decide the outcome, so parallel requests cannot squeeze in extra guesses or reuse a code.
    if (q('UPDATE otp_codes SET attempts = attempts + 1 WHERE id = ? AND attempts < ' . OTP_TRIES, [$row['id']])->rowCount() !== 1) {
        return false;
    }
    return hash_equals($row['code_hash'], private_hash("$userId:$code"))
        && q('UPDATE otp_codes SET consumed_at = NOW() WHERE id = ? AND consumed_at IS NULL', [$row['id']])->rowCount() === 1;
}

function authenticator_ok(int $userId, string $code): bool
{
    $row = q('SELECT totp_secret, totp_last_step FROM users WHERE id = ?', [$userId])->fetch();
    if (!$row || !$row['totp_secret']) {
        return false;
    }
    if (preg_match('/^\d{6}$/', $code)) {
        $step = totp_match(decrypt_secret($row['totp_secret']), $code, (int) $row['totp_last_step']);
        return $step > 0 && q('UPDATE users SET totp_last_step = ? WHERE id = ? AND totp_last_step < ?', [$step, $userId, $step])->rowCount() === 1;
    }
    $code = strtoupper(preg_replace('/[^a-z2-7]/i', '', $code));
    if (strlen($code) !== 16) {
        return false;
    }
    foreach (q('SELECT id, code_hash FROM recovery_codes WHERE user_id = ?', [$userId])->fetchAll() as $saved) {
        if (password_verify($code, $saved['code_hash'])) {
            audit('recovery_code_used', 'success', '', $userId);
            return q('DELETE FROM recovery_codes WHERE id = ?', [$saved['id']])->rowCount() === 1;
        }
    }
    return false;
}

/** @return string[] shown once, then only their hashes exist */
function enable_authenticator(int $userId, string $secret, int $step): array
{
    $codes = [];
    db()->beginTransaction();
    q('UPDATE users SET totp_secret = ?, totp_last_step = ? WHERE id = ?', [encrypt_secret($secret), $step, $userId]);
    q('DELETE FROM recovery_codes WHERE user_id = ?', [$userId]);
    for ($i = 0; $i < 8; $i++) {
        $code = base32_encode(random_bytes(10));
        q('INSERT INTO recovery_codes (user_id, code_hash) VALUES (?, ?)', [$userId, password_hash($code, PASSWORD_DEFAULT)]);
        $codes[] = implode('-', str_split($code, 4));
    }
    db()->commit();
    revoke_other_sessions($userId);
    $_SESSION['mfa'] = 'totp';
    audit('authenticator_enabled', 'success');
    return $codes;
}
