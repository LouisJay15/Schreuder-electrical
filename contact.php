<?php
require __DIR__ . '/backend/bootstrap.php';
const SEGMENTS = ['exchange' => 'A crypto exchange or platform', 'fintech' => 'A fintech', 'institution' => 'An institution', 'private' => 'A private holder', 'other' => 'Something else'];
$user = current_user();
$error = '';
$in = ['full_name' => $user['full_name'] ?? '', 'email' => $user['email'] ?? '', 'company' => $user['company'] ?? '', 'message' => '',
    'segment' => is_string($_GET['segment'] ?? null) && isset(SEGMENTS[$_GET['segment']]) ? $_GET['segment'] : ''];
if (is_post()) {
    require_csrf();
    $in = ['full_name' => line_input('full_name', 120), 'email' => $user['email'] ?? email_input('email'), 'company' => line_input('company', 160),
        'message' => text_input('message', 3000), 'segment' => line_input('segment', 20)];
    $error = match (true) {
        mb_strlen($in['full_name']) < 2 => 'Enter your name.',
        !valid_email($in['email']) => 'Enter an email address we can reply to.',
        !isset(SEGMENTS[$in['segment']]) => 'Choose the option that describes you.',
        mb_strlen($in['message']) < 10 => 'Tell us a little more in the message.',
        default => '',
    };
    if ($error === '') {
        enforce_limit('enquiry_ip', client_ip());
        enforce_limit('enquiry_email', $in['email']);
        q('INSERT INTO enquiries (user_id, full_name, email, company, segment, message) VALUES (?, ?, ?, ?, ?, ?)',
            [$user['id'] ?? null, $in['full_name'], $in['email'], $in['company'], $in['segment'], $in['message']]);
        $id = db()->lastInsertId();
        audit('enquiry_sent', 'success', "enquiry:$id");
        if (env('CONTACT_EMAIL')) {
            // No personal details in the email: staff read the enquiry in the admin area.
            send_mail(env('CONTACT_EMAIL'), "New website enquiry $id", 'A new enquiry is waiting: ' . site_url("/admin/enquiry?id=$id"));
        }
        flash('Thank you. Your enquiry has been received and the team will reply by email.');
        redirect('/contact');
    }
}
$csrf = csrf_field();
page_start(['title' => 'Talk to Aloe Credit', 'path' => '/contact', 'crumbs' => ['Contact' => '/contact'],
    'description' => 'Contact Aloe Credit about white-label crypto-backed lending for your platform, or a rand facility against digital assets for an institution or private holder.']);
?>
<div class="intro"><h1>Tell us what you are trying to do</h1><p>A few sentences are enough. We reply by email.</p></div>
<div class="two">
<form class="form" method="post" action="/contact">
  <?= form_error($error) . $csrf ?>
  <div class="field"><label for="segment">I am</label><select id="segment" name="segment" required><option value="">Choose one</option><?php foreach (SEGMENTS as $k => $v): ?><option value="<?= $k ?>"<?= $in['segment'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  <?= field('full_name', 'Your name', ['value' => $in['full_name'], 'autocomplete' => 'name', 'maxlength' => 120]) ?>
  <?= field('email', 'Email', ['type' => 'email', 'value' => $in['email'], 'autocomplete' => 'email', 'maxlength' => 190, 'readonly' => (bool) $user]) ?>
  <?= field('company', 'Company, if any', ['value' => $in['company'], 'autocomplete' => 'organization', 'maxlength' => 160, 'required' => false]) ?>
  <div class="field"><label for="message">Message</label><textarea id="message" name="message" required minlength="10" maxlength="3000" aria-describedby="message-hint"><?= e($in['message']) ?></textarea><p class="hint" id="message-hint">Please leave out ID numbers, passwords, seed phrases and private keys.</p></div>
  <button class="button">Send enquiry</button>
  <p class="hint">We use this only to reply to you. See the <a href="/privacy">privacy policy</a>.</p>
</form>
<div>
  <h2>What helps us answer well</h2>
  <p><b>Platforms:</b> which assets you hold for clients, roughly how many clients, and which licence you operate under.</p>
  <p><b>Borrowers:</b> which asset, its approximate value in rand, and what the loan is for.</p>
  <?php if (env('CONTACT_EMAIL')): ?><p><b>Email:</b> <a href="mailto:<?= e(env('CONTACT_EMAIL')) ?>"><?= e(env('CONTACT_EMAIL')) ?></a></p><?php endif; ?>
</div>
</div>
<?php page_end();
