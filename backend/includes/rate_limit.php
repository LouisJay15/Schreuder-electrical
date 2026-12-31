<?php
declare(strict_types=1);

/** [attempts, seconds] */
const RATE_LIMITS = [
    'login_pair'    => [5, 900],
    'login_ip'      => [20, 900],
    'login_account' => [30, 3600],
    'otp_check'     => [10, 900],
    'otp_send'      => [5, 1800],
    'totp_check'    => [6, 900],
    'reset_account' => [3, 3600],
    'reset_ip'      => [10, 3600],
    'reset_confirm' => [10, 3600],
    'register_ip'   => [5, 3600],
    'reauth'        => [6, 900],
    'enquiry_ip'    => [5, 3600],
    'enquiry_email' => [3, 86400],
];

/** Keyed hash, so the table never holds a readable IP or email address. */
function private_hash(string $value): string
{
    return hash_hmac('sha256', $value, env('APP_KEY', 'unset'));
}

function within_limit(string $bucket, string $who): bool
{
    [$max, $seconds] = RATE_LIMITS[$bucket];
    $id = private_hash($who);
    // Record first, then count. The other way round lets parallel requests all slip through.
    q('INSERT INTO rate_limit_events (bucket, identifier) VALUES (?, ?)', [$bucket, $id]);
    $count = (int) q(
        'SELECT COUNT(*) FROM rate_limit_events WHERE bucket = ? AND identifier = ? AND created_at > NOW() - INTERVAL ? SECOND',
        [$bucket, $id, $seconds]
    )->fetchColumn();
    return $count <= $max;
}

function enforce_limit(string $bucket, string $who): void
{
    if (!within_limit($bucket, $who)) {
        audit('rate_limited', 'blocked', $bucket);
        $seconds = RATE_LIMITS[$bucket][1];
        header('Retry-After: ' . $seconds);
        stop_with(429, 'Too many attempts', 'To keep accounts safe we have paused this for a while. Please try again in ' . max(1, intdiv($seconds, 60)) . ' minutes.');
    }
}
