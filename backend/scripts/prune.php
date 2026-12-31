<?php
declare(strict_types=1);
PHP_SAPI === 'cli' || exit;
require __DIR__ . '/../bootstrap.php';

// Run daily from cron. Keeps only what the privacy policy says we keep.
$jobs = [
    'rate_limit_events' => 'DELETE FROM rate_limit_events WHERE created_at < NOW() - INTERVAL 2 DAY',
    'otp_codes' => 'DELETE FROM otp_codes WHERE expires_at < NOW() - INTERVAL 1 DAY',
    'password_resets' => 'DELETE FROM password_resets WHERE expires_at < NOW() - INTERVAL 1 DAY',
    'unverified accounts' => 'DELETE FROM users WHERE email_verified_at IS NULL AND created_at < NOW() - INTERVAL 7 DAY',
    'closed enquiries' => "DELETE FROM enquiries WHERE status = 'closed' AND created_at < NOW() - INTERVAL 24 MONTH",
    'audit_log' => 'DELETE FROM audit_log WHERE created_at < NOW() - INTERVAL 24 MONTH',
];
foreach ($jobs as $name => $sql) {
    echo $name, ': ', q($sql)->rowCount(), PHP_EOL;
}
