<?php
require dirname(__DIR__) . '/backend/bootstrap.php';
require __DIR__ . '/articles.php';
page_start([
    'title' => 'Insights on crypto-backed lending in South Africa',
    'path' => '/insights/',
    'description' => 'Plain guides to borrowing rand against crypto in South Africa: how the loans work, margin call arithmetic, tax questions and white-label lending for exchanges.',
    'crumbs' => ['Insights' => '/insights/'],
]);
?>
<div class="intro"><h1>Understand the loan before you take it, or offer it</h1></div>
<ul class="list">
<?php foreach (ARTICLES as $slug => $a): ?>
  <li><a href="/insights/<?= $slug ?>"><b><?= e($a['title']) ?></b><span><?= e($a['summary']) ?></span></a></li>
<?php endforeach; ?>
</ul>
<?php page_end();
