<?php
declare(strict_types=1);

/** RFC 6238 time-based codes (SHA-1, 6 digits, 30 seconds): what authenticator apps expect. */

const BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

function base32_encode(string $bytes): string
{
    $bits = '';
    foreach (str_split($bytes) as $byte) {
        $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 5) as $chunk) {
        $out .= BASE32[bindec(str_pad($chunk, 5, '0'))];
    }
    return $out;
}

function totp_at(string $secret, int $step): string
{
    $hash = hash_hmac('sha1', pack('J', $step), $secret, true);
    $offset = ord($hash[19]) & 15;
    $number = unpack('N', substr($hash, $offset, 4))[1] & 0x7fffffff;
    return str_pad((string) ($number % 1000000), 6, '0', STR_PAD_LEFT);
}

/** @return int the matching time step, or 0. Steps at or before $lastStep were already used. */
function totp_match(string $secret, string $code, int $lastStep = 0): int
{
    $now = intdiv(time(), 30);
    $match = 0;
    foreach ([$now - 1, $now, $now + 1] as $step) {
        if ($step > $lastStep && hash_equals(totp_at($secret, $step), $code)) {
            $match = $step;
        }
    }
    return $match;
}

function app_key(): string
{
    $key = base64_decode(env('APP_KEY'), true);
    if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
        throw new RuntimeException('APP_KEY is missing or not 32 bytes. Run backend/scripts/make_key.php');
    }
    return $key;
}

function encrypt_secret(string $plain): string
{
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, app_key()));
}

function decrypt_secret(string $stored): string
{
    $raw = base64_decode($stored);
    $plain = sodium_crypto_secretbox_open(
        substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
        substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
        app_key()
    );
    if ($plain === false) {
        throw new RuntimeException('Stored authenticator secret could not be decrypted. Has APP_KEY changed?');
    }
    return $plain;
}
