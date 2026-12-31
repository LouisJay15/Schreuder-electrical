<?php
require dirname(__DIR__) . '/backend/bootstrap.php';
require __DIR__ . '/articles.php';
$slug = is_string($_GET['slug'] ?? null) ? $_GET['slug'] : '';
if (!isset(ARTICLES[$slug])) {
    stop_with(404, 'We could not find that article', 'It may have moved. All our articles are listed on the insights page.');
}
$a = ARTICLES[$slug];
$path = '/insights/' . $slug;
page_start([
    'title' => $a['title'],
    'path' => $path,
    'description' => $a['description'],
    'crumbs' => ['Insights' => '/insights/', $a['title'] => $path],
    'schema' => [['@type' => 'Article', 'headline' => $a['title'], 'description' => $a['description'], 'datePublished' => $a['date'], 'dateModified' => $a['date'],
        'mainEntityOfPage' => site_url($path), 'image' => site_url('/assets/img/share.png'), 'inLanguage' => 'en-ZA',
        'author' => ['@type' => 'Organization', 'name' => 'Aloe Credit', 'url' => site_url('/')], 'publisher' => ['@type' => 'Organization', 'name' => 'Aloe Credit', 'logo' => ['@type' => 'ImageObject', 'url' => site_url('/assets/img/logo-512.png')]]]],
]);
?>
<article>
  <div class="intro"><h1><?= e($a['title']) ?></h1><p class="hint">Aloe Credit, <time datetime="<?= $a['date'] ?>"><?= date('j F Y', strtotime($a['date'])) ?></time>. General information, not financial, legal or tax advice.</p></div>
  <div class="prose"><?php require __DIR__ . '/text/' . $slug . '.html'; ?></div>
</article>
<section class="block"><h2>Read next</h2><ul class="list">
<?php foreach (array_diff_key(ARTICLES, [$slug => 1]) as $s => $o): ?>
  <li><a href="/insights/<?= $s ?>"><b><?= e($o['title']) ?></b></a></li>
<?php endforeach; ?>
</ul></section>
<?php page_end();
