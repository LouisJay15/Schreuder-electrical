<?php
declare(strict_types=1);

const PASSWORD_HINT = 'At least 12 characters, with an upper-case letter, a lower-case letter, a number and a symbol.';

/** One line of text: control characters (including line breaks) become spaces, so it is safe in mail headers. */
function line_input(string $key, int $max): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        return '';
    }
    return mb_substr(trim(preg_replace('/[\p{C}\s]+/u', ' ', $value)), 0, $max);
}

function text_input(string $key, int $max): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        return '';
    }
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    return mb_substr(trim(preg_replace('/[^\P{C}\n\t]/u', '', $value)), 0, $max);
}

/** Never trimmed or altered: the person must be able to type exactly what they chose. */
function password_input(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? substr($value, 0, 1000) : '';
}

function email_input(string $key): string
{
    return mb_strtolower(line_input($key, 190));
}

function valid_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/** @return string '' when the password is acceptable, otherwise what to change */
function password_problem(string $password, string $email, string $name): string
{
    if (mb_strlen($password) < 12) {
        return 'Use at least 12 characters.';
    }
    // bcrypt ignores everything after 72 bytes, so a longer password would be weaker than it looks.
    if (strlen($password) > 72) {
        return 'Use at most 72 characters.';
    }
    foreach (['/\p{Lu}/u' => 'an upper-case letter', '/\p{Ll}/u' => 'a lower-case letter', '/\d/' => 'a number', '/[^\p{L}\d]/u' => 'a symbol'] as $rule => $what) {
        if (!preg_match($rule, $password)) {
            return "Add $what.";
        }
    }
    $lower = mb_strtolower($password);
    foreach (array_merge([explode('@', $email)[0], 'aloecredit'], explode(' ', mb_strtolower($name))) as $part) {
        if (mb_strlen($part) >= 4 && str_contains($lower, $part)) {
            return 'Leave out your name, email address and "Aloe Credit".';
        }
    }
    if (password_is_leaked($password)) {
        return 'This password has appeared in a known data leak. Choose a different one.';
    }
    return '';
}

/** Have I Been Pwned range check: only the first 5 characters of the SHA-1 leave this server. */
function password_is_leaked(string $password): bool
{
    if (env('HIBP_LEAK_CHECK', '1') !== '1') {
        return false;
    }
    $sha1 = strtoupper(sha1($password));
    $body = @file_get_contents('https://api.pwnedpasswords.com/range/' . substr($sha1, 0, 5), false, stream_context_create([
        'http' => ['timeout' => 3, 'header' => "User-Agent: AloeCredit\r\nAdd-Padding: true\r\n"],
    ]));
    if ($body === false) {
        // Fails open on purpose: an outage there must not stop people resetting a password here.
        error_log('Leaked-password check unavailable');
        return false;
    }
    return leak_list_contains($body, substr($sha1, 5));
}

function leak_list_contains(string $body, string $suffix): bool
{
    // Padding rows have a count of 0 and are not real matches.
    return (bool) preg_match('/^' . preg_quote($suffix, '/') . ':0*[1-9]/mi', $body);
}
