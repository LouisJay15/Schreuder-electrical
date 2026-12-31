<?php
require dirname(__DIR__) . '/backend/bootstrap.php';
$user = require_login();
if ($user['role'] !== 'admin') {
    stop_with(403, 'No access', 'Your account does not have access to this page.');
}
if ($_SESSION['mfa'] === 'totp') {
    redirect('/admin/');
}
if ($user['has_totp']) {
    reset_session();
    flash('Please sign in again with your authenticator app.');
    redirect('/login?next=/admin/');
}
$_SESSION['new_totp'] ??= base32_encode(random_bytes(20));
$key = $_SESSION['new_totp'];
$error = '';
$codes = [];
if (is_post()) {
    require_csrf();
    if (!password_confirmed((int) $user['id'])) {
        $error = 'Your password was not right.';
    } else {
        // Decode the same characters shown to the person.
        $bits = '';
        foreach (str_split($key) as $c) {
            $bits .= str_pad(decbin(strpos(BASE32, $c)), 5, '0', STR_PAD_LEFT);
        }
        $secret = implode('', array_map(static fn ($b) => chr(bindec($b)), str_split($bits, 8)));
        $step = totp_match($secret, preg_replace('/\D/', '', line_input('code', 12)));
        if ($step) {
            unset($_SESSION['new_totp']);
            $codes = enable_authenticator((int) $user['id'], $secret, $step);
        } else {
            $error = 'That code did not match. Check that the time on your phone is set automatically, then try the next code.';
        }
    }
}
$csrf = csrf_field();
page_start(['title' => 'Set up your authenticator app', 'path' => '/admin/two-factor', 'index' => false]);
if ($codes): ?>
<div class="auth"><h1>Save your recovery codes</h1><p>Each one works once if you lose your phone. Store them in a password manager. They will not be shown again.</p>
<ul class="key codes"><?php foreach ($codes as $c): ?><li><?= $c ?></li><?php endforeach; ?></ul>
<p><a class="button" href="/admin/">I have saved them</a></p></div>
<?php else: ?>
<div class="auth"><h1>Set up your authenticator app</h1><p>Staff accounts need a code from an app such as Google Authenticator, Microsoft Authenticator or 1Password. In the app, choose to enter a setup key and type this one:</p>
<p class="key"><?= implode(' ', str_split($key, 4)) ?></p>
<p>On your phone already? <a href="otpauth://totp/Aloe%20Credit:<?= rawurlencode($user['email']) ?>?secret=<?= $key ?>&amp;issuer=Aloe%20Credit">Open it in your app</a></p>
<form class="form" method="post" action="/admin/two-factor"><?= form_error($error) . $csrf ?>
  <?= field('current_password', 'Your password', ['type' => 'password', 'autocomplete' => 'current-password']) ?>
  <?= field('code', '6-digit code from the app', ['class' => 'code', 'inputmode' => 'numeric', 'autocomplete' => 'one-time-code', 'maxlength' => 7]) ?>
  <button class="button">Turn it on</button></form></div>
<?php endif;
page_end();
