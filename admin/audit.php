<?php
require dirname(__DIR__) . '/backend/bootstrap.php';
require_admin();
$rows = q('SELECT created_at, actor_id, action, target, outcome, ip FROM audit_log ORDER BY id DESC LIMIT 200')->fetchAll();
page_start(['title' => 'Audit log', 'path' => '/admin/audit', 'index' => false]);
?>
<div class="intro"><h1>Audit log</h1><p>The latest 200 events, in UTC. <a href="/admin/">Back to enquiries</a></p></div>
<div class="scroll"><table><thead><tr><th>Time</th><th>User</th><th>Action</th><th>Target</th><th>Outcome</th><th>Address</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['created_at']) ?></td><td><?= e((string) ($r['actor_id'] ?? '')) ?></td><td><?= e($r['action']) ?></td><td><?= e($r['target']) ?></td><td><?= e($r['outcome']) ?></td><td><?= e($r['ip']) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php page_end();
