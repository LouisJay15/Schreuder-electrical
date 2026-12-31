<?php
require __DIR__ . '/backend/bootstrap.php';
private_page();
if (current_user()) {
    redirect('/dashboard');
}
$error = '';
$name = $email = $company = '';
if (is_post()) {
    require_csrf();
    $name = line_input('full_name', 120);
    $email = email_input('email');
    $company = line_input('company', 160);
    $password = password_input('password');
    $error = match (true) {
        mb_strlen($name) < 2 => 'Enter your name.',
        !valid_email($email) => 'Enter a valid email address.',
        !hash_equals($password, password_input('password_again')) => 'The two passwords do not match.',
        ($_POST['agree'] ?? '') !== '1' => 'Please read and accept the website terms and privacy policy.',
        default => password_problem($password, $email, $name),
    };
    if ($error === '') {
        enforce_limit('register_ip', client_ip());
        enforce_limit('otp_send', $email);
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $user = q('SELECT id, email_verified_at FROM users WHERE email = ?', [$email])->fetch();
        if ($user && $user['email_verified_at']) {
            // The page looks the same either way. Only the owner of the mailbox learns the account exists.
            start_code_step(0, $email, 'email', '/dashboard');
            redirect_then('/verify', static fn () => send_mail($email, 'You already have an Aloe Credit account',
                "Someone tried to register with this email address, but it already has an account.\n\nIf it was you, sign in at " . site_url('/login') . ' or reset your password at ' . site_url('/forgot-password') . ".\n\nIf it was not you, you can ignore this message."));
        }
        // The role is never read from the form: new accounts are always clients.
        q('INSERT INTO users (full_name, email, company, password_hash) VALUES (?, ?, ?, ?)
           ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), company = VALUES(company), password_hash = VALUES(password_hash)', [$name, $email, $company, $hash]);
        $id = (int) q('SELECT id FROM users WHERE email = ?', [$email])->fetchColumn();
        audit('register', 'success', "user:$id");
        start_code_step($id, $email, 'email', '/dashboard');
        // Applied again once the code is confirmed, so nobody else can slip their own password in before that.
        $_SESSION['pending']['hash'] = $hash;
        redirect_then('/verify', static fn () => send_login_code($id, $email));
    }
}
$csrf = csrf_field();
page_start(['title' => 'Create an account', 'path' => '/register', 'index' => false]);
?>
<div class="auth"><h1>Create an account</h1><p>Use it to keep track of your enquiries with us. It is not a loan application.</p>
<form class="form" method="post" action="/register">
  <?= form_error($error) . $csrf ?>
  <?= field('full_name', 'Your name', ['value' => $name, 'autocomplete' => 'name', 'maxlength' => 120]) ?>
  <?= field('email', 'Email', ['type' => 'email', 'value' => $email, 'autocomplete' => 'username', 'maxlength' => 190]) ?>
  <?= field('company', 'Company, if any', ['value' => $company, 'autocomplete' => 'organization', 'maxlength' => 160, 'required' => false]) ?>
  <?= field('password', 'Password', ['type' => 'password', 'class' => 'pw', 'autocomplete' => 'new-password', 'minlength' => 12, 'maxlength' => 72], PASSWORD_HINT) ?>
  <?= field('password_again', 'Password again', ['type' => 'password', 'class' => 'pw', 'autocomplete' => 'new-password', 'maxlength' => 72]) ?>
  <label class="check"><input type="checkbox" data-show-password> Show passwords</label>
  <label class="check"><input type="checkbox" name="agree" value="1" required><span>I accept the <a href="/terms">website terms</a> and <a href="/privacy">privacy policy</a></span></label>
  <button class="button">Create account</button>
</form>
<p>Already registered? <a href="/login">Sign in</a></p></div>
<?php page_end();
