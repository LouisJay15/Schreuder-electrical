<?php
declare(strict_types=1);

const IDLE_SECONDS = 1800;
const ADMIN_IDLE_SECONDS = 900;
const ABSOLUTE_SECONDS = 28800;

function session_cookie_name(): string
{
    return is_https() ? '__Host-aloe' : 'aloe';
}

/** Public pages only open a session if the visitor already has one, so browsing sets no cookie. */
function session_exists(): bool
{
    return session_status() === PHP_SESSION_ACTIVE || isset($_COOKIE[session_cookie_name()]);
}

function open_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', (string) ABSOLUTE_SECONDS);
    session_name(session_cookie_name());
    // Lax, not Strict: Strict would drop the login when someone follows a link from their email.
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
    session_start();

    $now = time();
    $idle = ($_SESSION['mfa'] ?? '') === 'totp' ? ADMIN_IDLE_SECONDS : IDLE_SECONDS;
    if ($now - ($_SESSION['seen'] ?? $now) > $idle || $now - ($_SESSION['born'] ?? $now) > ABSOLUTE_SECONDS) {
        reset_session();
    }
    $_SESSION['born'] ??= $now;
    $_SESSION['seen'] = $now;
}

function reset_session(): void
{
    $_SESSION = ['born' => time(), 'seen' => time()];
    session_regenerate_id(true);
}

function csrf_field(): string
{
    open_session();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function require_csrf(): void
{
    open_session();
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        stop_with(403, 'This page has expired', 'It was open for a while, so for safety we did not send the form. Go back, refresh the page and try again.');
    }
}

function flash(string $message): void
{
    open_session();
    $_SESSION['flash'] = $message;
}

function take_flash(): string
{
    if (!session_exists()) {
        return '';
    }
    open_session();
    $message = $_SESSION['flash'] ?? '';
    unset($_SESSION['flash']);
    return $message;
}
