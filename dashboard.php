<?php
require __DIR__ . '/backend/bootstrap.php';
$user = require_login();
$id = (int) $user['id'];
$error = '';
if (is_post()) {
    require_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'sign_out_others') {
        revoke_other_sessions($id);
        audit('sessions_revoked', 'success');
        flash('Every other device has been signed out.');
        redirect('/dashboard');
    }
    if (!password_confirmed($id)) {
        $error = 'Your current password was not right, so nothing was changed.';
    } elseif ($action === 'password') {
        $password = password_input('password');
        $error = !hash_equals($password, password_input('password_again')) ? 'The two new passwords do not match.' : password_problem($password, $user['email'], $user['full_name']);
        if ($error === '') {
            set_password($id, $password);
            audit('password_changed', 'success');
            send_mail($user['email'], 'Your Aloe Credit password was changed', 'Your password has just been changed and every other device was signed out. If this was not you, reset it now at ' . site_url('/forgot-password') . '.');
            flash('Your password has been changed and every other device has been signed out.');
            redirect('/dashboard');
        }
    } elseif ($action === 'download') {
        $data = [
            'account' => q('SELECT full_name, email, company, created_at, email_verified_at FROM users WHERE id = ?', [$id])->fetch(),
            'enquiries' => q('SELECT full_name, email, company, segment, message, status, created_at FROM enquiries WHERE user_id = ? ORDER BY id', [$id])->fetchAll(),
            'security_records' => q('SELECT created_at, action, outcome, ip, user_agent FROM audit_log WHERE actor_id = ? ORDER BY id', [$id])->fetchAll(),
        ];
        audit('data_downloaded', 'success');
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="aloe-credit-my-data.json"');
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    } elseif ($action === 'close' && $user['role'] === 'client') {
        audit('account_closed', 'success', "user:$id");
        q('DELETE FROM enquiries WHERE user_id = ?', [$id]);
        q('DELETE FROM users WHERE id = ?', [$id]);
        reset_session();
        flash('Your account and enquiries have been deleted.');
        redirect('/login');
    }
}
$enquiries = q('SELECT created_at, segment, message, status FROM enquiries WHERE user_id = ? ORDER BY id DESC LIMIT 50', [$id])->fetchAll();
$status = ['new' => 'Received', 'in_review' => 'Being reviewed', 'meeting' => 'Meeting stage', 'closed' => 'Closed'];
$csrf = csrf_field();
page_start(['title' => 'My account', 'path' => '/dashboard', 'index' => false]);
?>
<div class="intro"><h1>Hello, <?= e($user['full_name']) ?></h1><p><?= e($user['email']) ?></p>
<div class="row"><a class="button" href="/contact">New enquiry</a><form method="post" action="/logout"><?= $csrf ?><button class="button plain">Sign out</button></form></div></div>
<?= form_error($error) ?>
<section class="block"><h2>Your enquiries</h2>
<?php if (!$enquiries): ?><p>You have not sent one from this account yet.</p><?php else: ?>
<div class="scroll"><table><thead><tr><th>Sent</th><th>Message</th><th>Status</th></tr></thead><tbody>
<?php foreach ($enquiries as $r): ?><tr><td><?= date('j M Y', strtotime($r['created_at'])) ?></td><td><?= e(mb_strimwidth($r['message'], 0, 140, '...')) ?></td><td><?= $status[$r['status']] ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></section>
<section class="block two"><div><h2>Change your password</h2>
<form class="form" method="post" action="/dashboard"><?= $csrf ?><input type="hidden" name="action" value="password">
  <?= field('current_password', 'Current password', ['type' => 'password', 'class' => 'pw', 'autocomplete' => 'current-password']) ?>
  <?= field('password', 'New password', ['type' => 'password', 'class' => 'pw', 'autocomplete' => 'new-password', 'minlength' => 12, 'maxlength' => 72], PASSWORD_HINT) ?>
  <?= field('password_again', 'New password again', ['type' => 'password', 'class' => 'pw', 'autocomplete' => 'new-password', 'maxlength' => 72]) ?>
  <label class="check"><input type="checkbox" data-show-password> Show passwords</label>
  <button class="button">Change password</button></form></div>
<div><h2>Devices</h2><p>Signed in somewhere you no longer use?</p><form method="post" action="/dashboard"><?= $csrf ?><input type="hidden" name="action" value="sign_out_others"><button class="button plain">Sign out all other devices</button></form>
<h2>Your data</h2><p>Download everything we hold about you<?= $user['role'] === 'client' ? ', or close the account. Closing it deletes your account and enquiries for good' : '' ?>.</p>
<form class="form" method="post" action="/dashboard"><?= $csrf ?>
  <div class="field"><label for="confirm">Current password</label><input id="confirm" name="current_password" type="password" autocomplete="current-password" required></div>
  <div class="row"><button class="button plain" name="action" value="download">Download my data</button><?php if ($user['role'] === 'client'): ?><button class="button danger" name="action" value="close">Close my account</button><?php endif; ?></div></form></div></section>
<?php page_end();
