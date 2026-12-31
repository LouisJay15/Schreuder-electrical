<?php
require __DIR__ . '/backend/bootstrap.php';
private_page();
open_session();
$pending = $_SESSION['pending'] ?? null;
if (!$pending || $pending['until'] < time()) {
    unset($_SESSION['pending']);
    flash('Please sign in to continue.');
    redirect('/login');
}
$totp = $pending['kind'] === 'totp';
$uid = $pending['uid'];
$who = $uid ? (string) $uid : 'none|' . $pending['email'];
$error = '';
if (is_post()) {
    require_csrf();
    if (($_POST['action'] ?? '') === 'resend' && !$totp) {
        enforce_limit('otp_send', $uid ? $who : $pending['email']);
        flash('If a new code can be sent to that address, it is on its way.');
        redirect_then('/verify', static function () use ($uid, $pending): void {
            if ($uid) {
                send_login_code($uid, $pending['email']);
            }
        });
    }
    enforce_limit($totp ? 'totp_check' : 'otp_check', $who);
    $code = $totp ? line_input('code', 40) : preg_replace('/\D/', '', line_input('code', 20));
    if ($uid && ($totp ? authenticator_ok($uid, preg_replace('/\s/', '', $code)) : login_code_ok($uid, $code))) {
        $user = q("SELECT id, session_version FROM users WHERE id = ? AND status = 'active'", [$uid])->fetch();
        if ($user) {
            if (!$totp) {
                q('UPDATE users SET email_verified_at = COALESCE(email_verified_at, NOW()), password_hash = COALESCE(?, password_hash) WHERE id = ?', [$pending['hash'] ?? null, $uid]);
            }
            sign_in($user, $totp ? 'totp' : 'email');
            redirect($pending['next']);
        }
    }
    audit('login_code', 'failure', $uid ? "user:$uid" : 'unknown');
    $error = $totp ? 'That code did not work. Wait for the next one in your app and try again.' : 'That code is not right, or it has expired. Check it, or send a new one.';
}
$csrf = csrf_field();
page_start(['title' => 'Enter your code', 'path' => '/verify', 'index' => false]);
?>
<div class="auth"><h1>Enter your code</h1>
<p><?= $totp ? 'Open your authenticator app and enter the 6-digit code for Aloe Credit. You can also use a recovery code.' : 'If the details are right, a 6-digit code is on its way to <b>' . e($pending['email']) . '</b>. It expires in 10 minutes.' ?></p>
<form class="form" method="post" action="/verify">
  <?= form_error($error) . $csrf ?>
  <?= field('code', 'Code', ['class' => 'code', 'inputmode' => $totp ? 'text' : 'numeric', 'autocomplete' => 'one-time-code', 'maxlength' => 24, 'autofocus' => true]) ?>
  <button class="button">Sign in</button>
</form>
<?php if (!$totp): ?><form method="post" action="/verify"><?= $csrf ?><input type="hidden" name="action" value="resend"><button class="button plain">Send a new code</button></form><?php endif; ?>
<p><a href="/login">Start again</a></p></div>
<?php page_end();
