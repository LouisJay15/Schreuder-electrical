<?php
require __DIR__ . '/backend/bootstrap.php';
$officer = env('INFO_OFFICER_NAME');
$mail = env('INFO_OFFICER_EMAIL') ?: env('CONTACT_EMAIL');
page_start(['title' => 'Privacy policy', 'path' => '/privacy', 'crumbs' => ['Privacy' => '/privacy'],
    'description' => 'What personal information this website collects, why, how long it is kept, who handles it, and how to get a copy or have it deleted under POPIA.']);
?>
<div class="intro"><h1>Privacy policy</h1><p>This covers the Aloe Credit website. A loan application has its own notice, given to you at the time.</p></div>
<div class="prose">
<p>Aloe Credit (Pty) Ltd is the responsible party under the Protection of Personal Information Act (POPIA).</p>
<h2>What we collect</h2>
<div class="scroll"><table><thead><tr><th>When</th><th>What</th><th>Why</th><th>Kept for</th></tr></thead><tbody>
<tr><th>You send an enquiry</th><td>Name, email, company, the type of client you are, and your message</td><td>To reply to you</td><td>24 months after it is closed</td></tr>
<tr><th>You open an account</th><td>Name, email, company, and a one-way scrambled version of your password</td><td>To give you secure access</td><td>Until you close it. Unconfirmed accounts are removed after 7 days</td></tr>
<tr><th>You sign in, or something important changes</th><td>Time, action, internet address and browser type</td><td>To detect misuse and investigate problems</td><td>24 months</td></tr>
<tr><th>You use a form</th><td>A scrambled version of your internet address or email</td><td>To limit repeated attempts</td><td>2 days</td></tr>
</tbody></table></div>
<h2>What we do not collect</h2>
<p>There is no advertising or analytics tracking. The guide on the home page runs in your browser, and your questions to it are not sent to us or to anyone else. Never send us a seed phrase, private key or password.</p>
<h2>Cookies</h2><p>We set one cookie, and only when you use a form or an account. It keeps you signed in and protects the form. It ends with your browser session, or after 8 hours at most.</p>
<h2>Who else handles it</h2><p>Our web host stores the site, its database and its email in our hosting account. When you choose a password, the first five characters of a scrambled version of it are checked with Have I Been Pwned, a service outside South Africa. It cannot work out your password or who you are from that. We do not sell personal information.</p>
<h2>Your rights</h2><p>You can ask what we hold, correct it, object to how we use it, or have it deleted. If you have an account you can download your data or close the account yourself. We may have to keep some records by law, and security records stay for their full period without your name or email.</p>
<h2>If something goes wrong</h2><p>If your information is accessed without permission, we will tell you and the Information Regulator as POPIA requires.</p>
<h2>Contact</h2>
<p><?= $officer ? 'Information Officer: ' . e($officer) . '. ' : '' ?><?= $mail ? 'Email <a href="mailto:' . e($mail) . '">' . e($mail) . '</a>, or use' : 'Use' ?> the <a href="/contact">contact form</a>. You can also complain to the <a href="https://inforegulator.org.za/">Information Regulator</a>.</p>
</div>
<?php page_end();
