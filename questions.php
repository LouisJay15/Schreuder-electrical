<?php
require __DIR__ . '/backend/bootstrap.php';
$topics = guide_data()['topics'];
$groups = [];
foreach ($topics as $t) {
    $groups[$t['cat']][] = $t;
}
page_start([
    'title' => 'Questions about crypto-backed loans',
    'path' => '/questions',
    'description' => 'Straight answers on rand loans against crypto in South Africa: loan-to-value, margin calls, custody, costs, tax, identity checks and partnering with Aloe Credit.',
    'crumbs' => ['Questions' => '/questions'],
    'schema' => [['@type' => 'FAQPage', 'mainEntity' => array_map(static fn ($t) => ['@type' => 'Question', 'name' => $t['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => implode(' ', $t['a'])]], $topics)]],
]);
$slug = static fn (string $s): string => 'c-' . strtolower(str_replace(' ', '-', $s));
?>
<div class="intro"><h1>Questions, answered plainly</h1><p>These are the same answers the guide on the home page gives.</p></div>
<div class="qa">
  <nav aria-label="Topics"><?php foreach ($groups as $name => $_): ?><a href="#<?= $slug($name) ?>"><?= e($name) ?></a><?php endforeach; ?></nav>
  <div>
  <?php foreach ($groups as $name => $items): ?>
    <section><h2 id="<?= $slug($name) ?>"><?= e($name) ?></h2>
    <?php foreach ($items as $t): ?>
      <details id="<?= e($t['id']) ?>" name="qa"><summary><?= e($t['q']) ?></summary><div>
        <?php foreach ($t['a'] as $p): ?><p><?= e($p) ?></p><?php endforeach; ?>
        <?php if (isset($t['link'])): ?><p><a href="<?= e($t['link'][0]) ?>"><?= e($t['link'][1]) ?></a></p><?php endif; ?>
      </div></details>
    <?php endforeach; ?></section>
  <?php endforeach; ?>
  </div>
</div>
<?php page_end();
