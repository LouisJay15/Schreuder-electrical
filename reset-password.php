<?php
require __DIR__ . '/backend/bootstrap.php';
private_page();
open_session();
// Move the token out of the address bar straight away, so it is not left in history or sent on in a referrer.
if (is_string($_GET['token'] ?? null)) {
    $_SESSION['reset_token'] = $_GET['token'];
    redirect('/reset-password');
}
$token = $_SESSION['reset_token'] ?? '';
$row = $token ? q("SELECT r.id, r.user_id, u.email, u.full_name FROM password_resets r JOIN users u ON u.id = r.user_id
    WHERE r.token_hash = ? AND r.consumed_at IS NULL AND r.expires_at > NOW() AND u.status = 'active'", [hash('sha256', $token)])->fetch() : false;
if (!$row) {
    unset($_SESSION['reset_token']);
    stop_with(410, 'This link no longer works', 'Reset links work once and expire after 30 minutes. Go to the sign-in page and ask for a new one.');
}
$error = '';
if (is_post()) {
    require_csrf();
    enforce_limit('reset_confirm', client_ip());
    $password = password_input('password');
    $error = !hash_equals($password, password_input('password_again')) ? 'The two passwords do not match.' : password_problem($password, $row['email'], $row['full_name']);
    if ($error === '') {
        if (q('UPDATE password_resets SET consumed_at = NOW() WHERE id = ? AND consumed_at IS NULL', [$row['id']])->rowCount() !== 1) {
            stop_with(410, 'This link no longer works', 'It has already been used. Go to the sign-in page and ask for a new one.');
        }
        set_password((int) $row['user_id'], $password);
        audit('password_reset', 'success', 'user:' . $row['user_id'], (int) $row['user_id']);
        reset_session();
        flash('Your password has been changed and every device has been signed out. Sign in with the new password.');
        send_mail($row['email'], 'Your Aloe Credit password was changed', 'Your password has just been changed and every device was signed out. If this was not you, reset it again now at ' . site_url('/forgot-password') . ' and contact us.');
        redirect('/login');
    }
}
$csrf = csrf_field();
page_start(['title' => 'Choose a new password', 'path' => '/reset-password', 'index' => false]);
?>
<div class="auth"><h1>Choose a new password</h1>
<form class="form" method="post" action="/reset-password"><?= form_error($error) . $csrf ?>
  <?= field('password', 'New password', ['type' => 'password', 'class' => 'pw', 'autocomplete' => 'new-password', 'minlength' => 12, 'maxlength' => 72], PASSWORD_HINT) ?>
  <?= field('password_again', 'New password again', ['type' => 'password', 'class' => 'pw', 'autocomplete' => 'new-password', 'maxlength' => 72]) ?>
  <label class="check"><input type="checkbox" data-show-password> Show passwords</label>
  <button class="button">Change password</button></form></div>
<?php page_end();
