<?php
require __DIR__ . '/backend/bootstrap.php';
private_page();
if (current_user()) {
    redirect('/dashboard');
}
$error = '';
$email = '';
$next = safe_next($_POST['next'] ?? $_GET['next'] ?? '');
if (is_post()) {
    require_csrf();
    $email = email_input('email');
    $password = password_input('password');
    enforce_limit('login_ip', client_ip());
    enforce_limit('login_pair', $email . '|' . client_ip());
    enforce_limit('login_account', $email);
    $user = q('SELECT id, email, role, status, password_hash, totp_secret FROM users WHERE email = ?', [$email])->fetch();
    // Same work whether or not the account exists.
    $ok = password_verify($password, $user['password_hash'] ?? password_hash('no such account', PASSWORD_DEFAULT));
    if ($user && $ok && $user['status'] === 'active') {
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
        if ($user['totp_secret']) {
            start_code_step((int) $user['id'], $user['email'], 'totp', $next ?: '/admin/');
            redirect('/verify');
        }
        enforce_limit('otp_send', (string) $user['id']);
        start_code_step((int) $user['id'], $user['email'], 'email', $next ?: ($user['role'] === 'admin' ? '/admin/' : '/dashboard'));
        if (!send_login_code((int) $user['id'], $user['email'])) {
            unset($_SESSION['pending']);
            stop_with(503, 'We could not send your code', 'Your password was accepted, but the email did not go out. Please try again in a few minutes.');
        }
        redirect('/verify');
    }
    audit('login', 'failure', $user ? 'user:' . $user['id'] : 'unknown');
    $error = 'That email and password do not match. Check both and try again.';
}
$csrf = csrf_field();
page_start(['title' => 'Sign in', 'path' => '/login', 'index' => false]);
?>
<div class="auth"><h1>Sign in</h1>
<form class="form" method="post" action="/login">
  <?= form_error($error) . $csrf ?><input type="hidden" name="next" value="<?= e($next) ?>">
  <?= field('email', 'Email', ['type' => 'email', 'value' => $email, 'autocomplete' => 'username', 'maxlength' => 190]) ?>
  <?= field('password', 'Password', ['type' => 'password', 'class' => 'pw', 'autocomplete' => 'current-password']) ?>
  <label class="check"><input type="checkbox" data-show-password> Show password</label>
  <button class="button">Continue</button>
</form>
<p><a href="/forgot-password">Forgot your password?</a></p><p>New here? <a href="/register">Create an account</a></p></div>
<?php page_end();
