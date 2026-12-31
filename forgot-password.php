<?php
require __DIR__ . '/backend/bootstrap.php';
private_page();
$error = '';
if (is_post()) {
    require_csrf();
    $email = email_input('email');
    if (valid_email($email)) {
        enforce_limit('reset_ip', client_ip());
        enforce_limit('reset_account', $email);
        flash('If there is an account for that address, a reset link is on its way. It works once and expires in 30 minutes.');
        redirect_then('/forgot-password', static function () use ($email): void {
            $user = q("SELECT id FROM users WHERE email = ? AND status = 'active'", [$email])->fetch();
            if (!$user) {
                return;
            }
            $token = bin2hex(random_bytes(32));
            q('UPDATE password_resets SET consumed_at = NOW() WHERE user_id = ? AND consumed_at IS NULL', [$user['id']]);
            q('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, NOW() + INTERVAL 30 MINUTE)', [$user['id'], hash('sha256', $token)]);
            audit('password_reset_requested', 'success', 'user:' . $user['id'], (int) $user['id']);
            send_mail($email, 'Reset your Aloe Credit password', "Use this link to choose a new password:\n\n" . site_url('/reset-password?token=' . $token)
                . "\n\nIt works once and expires in 30 minutes. If you did not ask for it, you can ignore this message and your password stays the same.");
        });
    }
    $error = 'Enter a valid email address.';
}
$csrf = csrf_field();
page_start(['title' => 'Reset your password', 'path' => '/forgot-password', 'index' => false]);
?>
<div class="auth"><h1>Reset your password</h1><p>Enter your email address and we will send you a link.</p>
<form class="form" method="post" action="/forgot-password"><?= form_error($error) . $csrf ?>
  <?= field('email', 'Email', ['type' => 'email', 'autocomplete' => 'username', 'maxlength' => 190]) ?>
  <button class="button">Send the link</button></form>
<p><a href="/login">Back to sign in</a></p></div>
<?php page_end();
