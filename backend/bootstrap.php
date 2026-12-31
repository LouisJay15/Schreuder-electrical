<?php
declare(strict_types=1);

date_default_timezone_set('UTC');
ini_set('display_errors', '0');

require_once __DIR__ . '/env.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/http.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/rate_limit.php';
require_once __DIR__ . '/includes/input.php';
require_once __DIR__ . '/includes/mailer.php';
require_once __DIR__ . '/includes/totp.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/view.php';

if (PHP_SAPI !== 'cli') {
    send_security_headers();
    set_exception_handler(static function (Throwable $e): void {
        error_log(get_class($e) . ': ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
        if (!headers_sent()) {
            stop_with(500, 'Something went wrong', 'The page could not be loaded. Please try again in a few minutes.');
        }
    });
}
