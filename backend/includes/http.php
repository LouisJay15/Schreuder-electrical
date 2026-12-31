<?php
declare(strict_types=1);

function client_ip(): string
{
    $remote = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $trusted = array_filter(array_map('trim', explode(',', env('TRUSTED_PROXIES'))));
    if (!in_array($remote, $trusted, true)) {
        return $remote;
    }
    // Walk from the right: the last address not added by our own proxies.
    foreach (array_reverse(array_map('trim', explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))) as $hop) {
        if (filter_var($hop, FILTER_VALIDATE_IP) && !in_array($hop, $trusted, true)) {
            return $hop;
        }
    }
    return $remote;
}

function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    // Only ever makes the cookie stricter, so a forged header is harmless here.
    return ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

function send_security_headers(): void
{
    header_remove('X-Powered-By');
    header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self' data:; "
        . "font-src 'self'; connect-src 'self'; manifest-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Cross-Origin-Opener-Policy: same-origin');
    header('Permissions-Policy: geolocation=(), camera=(), microphone=(), payment=()');
    if (is_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

function private_page(): void
{
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Where to go after login. Only our own account areas; anything else is ignored. */
function safe_next(mixed $next): string
{
    return is_string($next) && preg_match('#^/(dashboard|admin/[a-z-]*)$#', $next) ? $next : '';
}

/** Sends the redirect first, then does the slow work, so response time does not reveal whether an account exists. */
function redirect_then(string $path, callable $work): never
{
    session_write_close();
    ignore_user_abort(true);
    header('Location: ' . $path, true, 303);
    header('Content-Length: 0');
    header('Connection: close');
    while (ob_get_level()) {
        ob_end_clean();
    }
    flush();
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    }
    $work();
    exit;
}
