<?php
require __DIR__ . '/backend/bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');
// Sign-in pages carry their own noindex, so they are not listed here.
echo "User-agent: *\nDisallow: /admin/\nDisallow: /dashboard\n\nSitemap: ", site_url('/sitemap.xml'), "\n";
