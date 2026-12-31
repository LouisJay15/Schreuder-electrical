<?php
require dirname(__DIR__) . '/backend/bootstrap.php';
$user = require_admin();
const STATUSES = ['new' => 'New', 'in_review' => 'In review', 'meeting' => 'Meeting', 'closed' => 'Closed'];
$id = (int) ($_GET['id'] ?? 0);
$row = q('SELECT * FROM enquiries WHERE id = ?', [$id])->fetch();
if (!$row) {
    stop_with(404, 'We could not find that enquiry', 'It may have been deleted at the person\'s request.');
}
if (is_post()) {
    require_csrf();
    $status = $_POST['status'] ?? '';
    if (is_string($status) && isset(STATUSES[$status])) {
        q('UPDATE enquiries SET status = ? WHERE id = ?', [$status, $id]);
        audit('enquiry_status_' . $status, 'success', "enquiry:$id");
        flash('Status saved.');
    }
    redirect("/admin/enquiry?id=$id");
}
audit('enquiry_viewed', 'success', "enquiry:$id");
$csrf = csrf_field();
page_start(['title' => 'Enquiry', 'path' => '/admin/enquiry', 'index' => false]);
?>
<div class="intro"><h1><?= e($row['full_name']) ?></h1><p><a href="/admin/">All enquiries</a></p></div>
<dl class="facts"><dt>Email</dt><dd><a href="mailto:<?= e($row['email']) ?>"><?= e($row['email']) ?></a></dd><dt>Company</dt><dd><?= e($row['company']) ?: 'Not given' ?></dd><dt>Type</dt><dd><?= e(ucfirst($row['segment'])) ?></dd><dt>Received</dt><dd><?= date('j F Y H:i', strtotime($row['created_at'])) ?> UTC</dd><dt>Message</dt><dd class="message"><?= e($row['message']) ?></dd></dl>
<form class="form block" method="post" action="/admin/enquiry?id=<?= $id ?>"><?= $csrf ?>
<div class="field"><label for="status">Status</label><select id="status" name="status"><?php foreach (STATUSES as $k => $v): ?><option value="<?= $k ?>"<?= $k === $row['status'] ? ' selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div><button class="button">Save status</button></form>
<?php page_end();
