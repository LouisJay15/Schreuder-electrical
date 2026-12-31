<?php
require __DIR__ . '/backend/bootstrap.php';
page_start([
    'title' => 'Security and fraud warnings',
    'path' => '/security',
    'description' => 'How Aloe Credit protects accounts on this site, what we will never ask you for, and how to report a security problem or a fake Aloe Credit message.',
    'crumbs' => ['Security' => '/security'],
]);
?>
<div class="intro"><h1>What we will never ask you for</h1><p>Your seed phrase. Your private key. Your exchange password. A sign-in code. A payment to release a loan.</p></div>
<section class="block"><h2>How accounts on this site are protected</h2>
  <dl class="facts">
    <dt>Two steps to sign in</dt><dd>Your password, then a code by email that works once and expires in 10 minutes. Staff use an authenticator app.</dd>
    <dt>Stronger passwords</dt><dd>At least 12 characters, and checked against known data leaks. Only the first five characters of a scrambled version leave our server for that check.</dd>
    <dt>Limits on guessing</dt><dd>Sign-in, codes and password resets are paused after repeated attempts.</dd>
    <dt>Sessions</dt><dd>You are signed out after 30 minutes without activity, and after 8 hours in any case. Changing your password signs out every device.</dd>
    <dt>No tracking</dt><dd>No advertising or analytics scripts run on this site.</dd>
  </dl>
</section>
<section class="block two"><h2>Report a problem</h2><div><p>If you find a security problem, or get a message that pretends to be from us, <a href="/contact">tell us through the contact form</a>. Please do not include passwords or client information.</p><p>If you have already shared a seed phrase or a password, move your assets and change the password first, then write to us.</p></div></section>
<?php page_end();
