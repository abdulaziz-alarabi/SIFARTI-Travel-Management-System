<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_visitor();

$uid = current_user()['id'];
$pdo = db();
$errors = [];
$v = ['complaint_type' => '', 'booking_id' => '', 'notes' => ''];

$mine = $pdo->prepare('SELECT booking_id, CONCAT(\'#\', booking_id, \' — \', start_date) AS t FROM bookings WHERE user_id = ? ORDER BY booking_id DESC');
$mine->execute([$uid]);
$myBookings = $mine->fetchAll(PDO::FETCH_KEY_PAIR);

if (is_post()) {
    csrf_verify();
    $v = ['complaint_type' => post('complaint_type'), 'booking_id' => post('booking_id'), 'notes' => post('notes')];
    if (!isset(labels('complaint_type')[$v['complaint_type']])) $errors['complaint_type'] = 'اختر نوع الشكوى.';
    if (strlen_u($v['notes']) < 10 || strlen_u($v['notes']) > 2000) $errors['notes'] = 'نص الشكوى من 10 إلى 2000 حرف.';
    $bid = null;
    if ($v['booking_id'] !== '') {
        $bid = (int) $v['booking_id'];
        if (!isset($myBookings[$bid])) $errors['booking_id'] = 'الحجز غير صالح.';   // must be the visitor's own booking
    }
    if (!$errors) {
        $pdo->prepare('INSERT INTO complaints (user_id, booking_id, complaint_type, notes) VALUES (?,?,?,?)')
            ->execute([$uid, $bid, $v['complaint_type'], $v['notes']]);
        flash('success', 'تم إرسال شكواك بنجاح وسيتم مراجعتها.');
        redirect('visitor/complaints.php');
    }
}

$list = $pdo->prepare('SELECT * FROM complaints WHERE user_id = ? ORDER BY created_at DESC, complaint_id DESC');
$list->execute([$uid]);
$rows = $list->fetchAll();

$pageTitle = 'الشكاوى';
$area = 'visitor';
$navActive = 'complaints.php';
require ROOT_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-5"><div class="card"><div class="card-header">تقديم شكوى جديدة</div><div class="card-body">
    <form method="post" class="needs-validation" novalidate><?= csrf_field() ?>
      <div class="mb-3"><label class="form-label req" for="complaint_type">نوع الشكوى</label>
        <select class="form-select" id="complaint_type" name="complaint_type" required><?= options('complaint_type', $v['complaint_type'], true) ?></select><?= err($errors, 'complaint_type') ?></div>
      <div class="mb-3"><label class="form-label" for="booking_id">الحجز المرتبط (اختياري)</label>
        <select class="form-select" id="booking_id" name="booking_id"><?= options_from($myBookings, $v['booking_id'], true, 'بدون') ?></select><?= err($errors, 'booking_id') ?></div>
      <div class="mb-3"><label class="form-label req" for="notes">تفاصيل الشكوى</label>
        <textarea class="form-control" rows="5" id="notes" name="notes" required minlength="10" maxlength="2000"><?= e($v['notes']) ?></textarea><?= err($errors, 'notes') ?></div>
      <button class="btn btn-primary">إرسال الشكوى</button>
    </form></div></div></div>
  <div class="col-lg-7"><div class="card"><div class="card-header">شكاواي</div>
    <div class="list-group list-group-flush">
      <?php foreach ($rows as $c): ?>
        <div class="list-group-item">
          <div class="d-flex align-items-center gap-2 mb-1"><strong>#<?= (int) $c['complaint_id'] ?> · <?= e(lbl('complaint_type', $c['complaint_type'])) ?></strong>
            <?= badge('complaint_status', $c['status']) ?><span class="ms-auto small text-muted"><?= e(fmt_date($c['created_at'])) ?></span></div>
          <div><?= nl2br(e($c['notes'])) ?></div>
          <?php if ($c['admin_response']): ?><div class="mt-2 p-2 bg-light rounded small"><strong>رد الإدارة:</strong> <?= nl2br(e($c['admin_response'])) ?></div><?php endif; ?>
        </div>
      <?php endforeach; ?>
      <?php if (!$rows): ?><div class="empty">لم تقدّم أي شكوى بعد.</div><?php endif; ?>
    </div></div></div>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
