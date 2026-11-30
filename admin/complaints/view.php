<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_staff();
$pdo = db();
$id = (int) get('id');
$s = $pdo->prepare('SELECT c.*, u.name AS visitor_name, u.phone AS visitor_phone, e.name AS handler FROM complaints c JOIN users u ON u.user_id = c.user_id LEFT JOIN employees e ON e.employee_id = c.handled_by WHERE c.complaint_id = ?');
$s->execute([$id]);
$c = $s->fetch();
if (!$c) { flash('danger', 'الشكوى غير موجودة.'); redirect('admin/complaints/index.php'); }

$errors = [];
if (is_post()) {
    csrf_verify();
    $status = post('status'); $resp = post('admin_response');
    if (!isset(labels('complaint_status')[$status])) $errors['status'] = 'حالة غير صالحة.';
    if (strlen_u($resp) > 2000) $errors['admin_response'] = 'الرد طويل جداً.';
    if (in_array($status, ['resolved', 'rejected'], true) && strlen_u($resp) < 3) $errors['admin_response'] = 'اكتب رداً عند الحل أو الرفض.';
    if (!$errors) {
        $pdo->prepare('UPDATE complaints SET status = ?, admin_response = ?, handled_by = ? WHERE complaint_id = ?')
            ->execute([$status, $resp !== '' ? $resp : null, current_user()['id'], $id]);
        flash('success', 'تم تحديث الشكوى.');
        redirect('admin/complaints/view.php?id=' . $id);
    }
    $c['status'] = $status; $c['admin_response'] = $resp;
}
$pageTitle = 'الشكوى #' . $id;
$area = 'admin';
$navActive = 'complaints';
require ROOT_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-6"><div class="card"><div class="card-header">تفاصيل الشكوى <?= badge('complaint_status', $c['status']) ?></div><div class="card-body">
    <dl class="row"><dt class="col-4">الزائر</dt><dd class="col-8"><a href="<?= e(url('admin/visitors/view.php?id=' . (int) $c['user_id'])) ?>"><?= e($c['visitor_name']) ?></a> · <span dir="ltr"><?= e($c['visitor_phone']) ?></span></dd>
      <dt class="col-4">النوع</dt><dd class="col-8"><?= e(lbl('complaint_type', $c['complaint_type'])) ?></dd>
      <dt class="col-4">الحجز</dt><dd class="col-8"><?= $c['booking_id'] ? '<a href="' . e(url('admin/bookings/view.php?id=' . (int) $c['booking_id'])) . '">#' . (int) $c['booking_id'] . '</a>' : '—' ?></dd>
      <dt class="col-4">التاريخ</dt><dd class="col-8"><?= e(fmt_date($c['created_at'])) ?></dd>
      <dt class="col-4">آخر معالجة</dt><dd class="col-8"><?= e($c['handler'] ?? '—') ?></dd></dl>
    <div class="p-3 bg-light rounded"><?= nl2br(e($c['notes'])) ?></div></div></div></div>
  <div class="col-lg-6"><div class="card"><div class="card-header">المعالجة والرد</div><div class="card-body">
    <form method="post" class="needs-validation" novalidate><?= csrf_field() ?>
      <div class="mb-3"><label class="form-label req" for="status">الحالة</label><select class="form-select" id="status" name="status"><?= options('complaint_status', $c['status']) ?></select><?= err($errors, 'status') ?></div>
      <div class="mb-3"><label class="form-label" for="admin_response">الرد على الزائر</label><textarea class="form-control" rows="5" id="admin_response" name="admin_response" maxlength="2000"><?= e($c['admin_response'] ?? '') ?></textarea><?= err($errors, 'admin_response') ?></div>
      <button class="btn btn-primary">حفظ</button> <a class="btn btn-light" href="index.php">رجوع</a></form></div></div></div>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
