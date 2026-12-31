<?php
require dirname(__DIR__) . '/backend/bootstrap.php';
$user = require_admin();
const STATUSES = ['new' => 'New', 'in_review' => 'In review', 'meeting' => 'Meeting', 'closed' => 'Closed'];
$status = is_string($_GET['status'] ?? null) && isset(STATUSES[$_GET['status']]) ? $_GET['status'] : 'new';
$before = max(0, (int) ($_GET['before'] ?? 0));
$rows = q('SELECT id, created_at, full_name, company, segment FROM enquiries WHERE status = ?' . ($before ? ' AND id < ?' : '') . ' ORDER BY id DESC LIMIT 51', $before ? [$status, $before] : [$status])->fetchAll();
$more = count($rows) > 50;
$rows = array_slice($rows, 0, 50);
$counts = q('SELECT status, COUNT(*) FROM enquiries GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$csrf = csrf_field();
page_start(['title' => 'Enquiries', 'path' => '/admin/', 'index' => false]);
?>
<div class="intro"><h1>Enquiries</h1><div class="row">
<?php foreach (STATUSES as $k => $v): ?><a class="button small<?= $k === $status ? '' : ' plain' ?>" href="/admin/?status=<?= $k ?>"<?= $k === $status ? ' aria-current="true"' : '' ?>><?= $v ?> (<?= (int) ($counts[$k] ?? 0) ?>)</a><?php endforeach; ?></div>
<div class="row"><a href="/admin/audit">Audit log</a><a href="/dashboard">My account</a><form method="post" action="/logout"><?= $csrf ?><button class="button small plain">Sign out</button></form></div></div>
<?php if (!$rows): ?><p>Nothing here.</p><?php else: ?>
<div class="scroll"><table><thead><tr><th>Received</th><th>Name</th><th>Company</th><th>Type</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= date('j M Y H:i', strtotime($r['created_at'])) ?></td><th scope="row"><a href="/admin/enquiry?id=<?= (int) $r['id'] ?>"><?= e($r['full_name']) ?></a></th><td><?= e($r['company']) ?></td><td><?= e(ucfirst($r['segment'])) ?></td></tr><?php endforeach; ?>
</tbody></table></div><p class="hint">Times are UTC. South Africa is two hours ahead.</p>
<?php if ($more): ?><p><a href="/admin/?status=<?= $status ?>&amp;before=<?= (int) end($rows)['id'] ?>">Older enquiries</a></p><?php endif; endif;
page_end();
