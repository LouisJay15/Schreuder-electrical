<?php
declare(strict_types=1);
PHP_SAPI === 'cli' || exit;
require __DIR__ . '/../bootstrap.php';

// Usage: php make_admin.php person@company.co.za [--reset-2fa]
// The person registers on the site first. There is no way to become an admin through the website.
$email = mb_strtolower($argv[1] ?? '');
$reset = in_array('--reset-2fa', $argv, true);
$user = q('SELECT id FROM users WHERE email = ? AND email_verified_at IS NOT NULL', [$email])->fetch();
if (!$user) {
    fwrite(STDERR, "No verified account with that email. Register and sign in once first.\n");
    exit(1);
}
q("UPDATE users SET role = 'admin', session_version = session_version + 1" . ($reset ? ', totp_secret = NULL, totp_last_step = 0' : '') . ' WHERE id = ?', [$user['id']]);
if ($reset) {
    q('DELETE FROM recovery_codes WHERE user_id = ?', [$user['id']]);
}
audit($reset ? 'admin_2fa_reset' : 'admin_granted', 'success', 'user:' . $user['id']);
echo "Done. They set up an authenticator app the next time they open /admin/.\n";
