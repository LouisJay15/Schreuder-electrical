<?php
require __DIR__ . '/backend/bootstrap.php';
require __DIR__ . '/insights/articles.php';
header('Content-Type: application/xml; charset=utf-8');
$pages = ['/' => 'index.php', '/partners' => 'partners.php', '/borrowers' => 'borrowers.php', '/loan-simulator' => 'loan-simulator.php', '/questions' => 'assets/data/guide.json', '/insights/' => 'insights/articles.php',
    '/about' => 'about.php', '/security' => 'security.php', '/contact' => 'contact.php', '/risk-disclosure' => 'risk-disclosure.php', '/privacy' => 'privacy.php', '/terms' => 'terms.php'];
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
foreach ($pages as $path => $file) {
    echo '<url><loc>', e(site_url($path)), '</loc><lastmod>', gmdate('Y-m-d', filemtime(__DIR__ . '/' . $file)), "</lastmod></url>\n";
}
foreach (ARTICLES as $slug => $a) {
    echo '<url><loc>', e(site_url('/insights/' . $slug)), '</loc><lastmod>', $a['date'], "</lastmod></url>\n";
}
echo '</urlset>';
