<?php $navUser = current_user(); ?>
<a class="skip-link" href="#main">Skip to content</a>
<div class="scroll-progress" aria-hidden="true"><span></span></div>
<header class="site-header">
  <div class="container nav">
    <a class="brand" href="/">
      <?php require __DIR__ . '/logo-mark.php'; ?>
      Aloe Credit
    </a>
    <button class="nav-toggle" aria-label="Open menu" aria-expanded="false">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
    </button>
    <ul class="nav-links">
      <li><a href="/about">About</a></li>
      <li><a href="/services">Loans</a></li>
      <li><a href="/loan-calculator">Calculator</a></li>
      <li><a href="/blog">Blog</a></li>
      <li><a href="/faq">FAQ</a></li>
      <li><a href="/contact">Contact</a></li>
      <?php if ($navUser): ?>
        <li><a href="<?= $navUser['role'] === 'admin' ? '/admin/' : '/dashboard' ?>">My Account</a></li>
      <?php else: ?>
        <li><a href="/login">Log in</a></li>
      <?php endif; ?>
    </ul>
    <div class="nav-actions">
      <a href="/apply" class="btn btn-primary">Apply Now</a>
    </div>
  </div>
</header>
