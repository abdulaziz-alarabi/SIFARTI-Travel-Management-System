<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_visitor();

$uid = current_user()['id'];
$pdo = db();

// Cancel own pending booking
if (is_post()) {
    csrf_verify();
    $bid = (int) post('booking_id');
    $pdo->prepare('UPDATE bookings SET status = \'cancelled\' WHERE booking_id = ? AND user_id = ? AND status = \'pending\'')->execute([$bid, $uid]);
    flash('success', 'تم إلغاء الحجز (إن كان قيد المراجعة).');
    redirect('visitor/bookings.php');
}

$id = (int) get('id');
$pageTitle = 'حجوزاتي';
$area = 'visitor';
$navActive = 'bookings.php';

if ($id > 0) {
    $s = $pdo->prepare('SELECT b.*, h.name AS hotel_name, c.campaign_name FROM bookings b LEFT JOIN hotels h ON h.hotel_id = b.hotel_id LEFT JOIN campaigns c ON c.campaign_code = b.campaign_code WHERE b.booking_id = ? AND b.user_id = ?');
    $s->execute([$id, $uid]);
    $b = $s->fetch();
    if (!$b) { flash('danger', 'الحجز غير موجود.'); redirect('visitor/bookings.php'); }
    $r = $pdo->prepare('SELECT rb.*, ro.room_type, h.name AS hotel_name FROM rooms_booking rb JOIN rooms ro ON ro.room_id = rb.room_id JOIN hotels h ON h.hotel_id = ro.hotel_id WHERE rb.booking_id = ?');
    $r->execute([$id]); $rooms = $r->fetchAll();
    $t = $pdo->prepare('SELECT ta.vehicles_count, t.name, t.type FROM transport_assignments ta JOIN transport t ON t.transport_id = ta.transport_id WHERE ta.booking_id = ?');
    $t->execute([$id]); $trans = $t->fetchAll();
    $pageTitle = 'تفاصيل الحجز #' . $id;
    require ROOT_PATH . '/includes/header.php';
?>
<div class="d-flex align-items-center mb-3"><h1 class="h4 mb-0">حجز #<?= (int) $b['booking_id'] ?> <?= badge('booking_status', $b['status']) ?></h1>
  <a class="btn btn-light ms-auto" href="<?= e(url('visitor/bookings.php')) ?>">رجوع</a></div>
<div class="row g-3">
  <div class="col-lg-7"><div class="card"><div class="card-header">بيانات الحجز</div><div class="card-body"><dl class="row mb-0">
    <dt class="col-sm-4">نوع الحجز</dt><dd class="col-sm-8"><?= e(lbl('booking_type', $b['booking_type'])) ?> — <?= e(lbl('trip_type', $b['trip_type'])) ?></dd>
    <dt class="col-sm-4">الفترة</dt><dd class="col-sm-8"><?= e(fmt_date($b['start_date'])) ?> → <?= e(fmt_date($b['end_date'])) ?></dd>
    <dt class="col-sm-4">عدد الأشخاص</dt><dd class="col-sm-8"><?= (int) $b['num_people'] ?></dd>
    <dt class="col-sm-4">الغرفة المطلوبة</dt><dd class="col-sm-8"><?= e(lbl('room_type', $b['room_type'])) ?></dd>
    <dt class="col-sm-4">النقل المطلوب</dt><dd class="col-sm-8"><?= e(lbl('transport_type', $b['transport_type'])) ?></dd>
    <dt class="col-sm-4">الفندق المفضّل</dt><dd class="col-sm-8"><?= e($b['hotel_name'] ?? '—') ?></dd>
    <dt class="col-sm-4">الحملة</dt><dd class="col-sm-8"><?= e($b['campaign_name'] ?? '—') ?></dd>
    <dt class="col-sm-4">جوال التواصل</dt><dd class="col-sm-8" dir="ltr"><?= e($b['phone']) ?></dd>
    <dt class="col-sm-4">خدمات إضافية</dt><dd class="col-sm-8"><?= e($b['extra_services'] ?? '—') ?></dd>
  </dl></div></div></div>
  <div class="col-lg-5">
    <div class="card mb-3"><div class="card-header">الإقامة المعيّنة</div><div class="card-body">
      <?php foreach ($rooms as $x): ?><div class="mb-1"><?= e($x['hotel_name']) ?> — <?= (int) $x['rooms_count'] ?> غرفة <?= e(lbl('room_type', $x['room_type'])) ?></div><?php endforeach; ?>
      <?php if (!$rooms): ?><span class="text-muted">لم يتم تعيين غرف بعد.</span><?php endif; ?></div></div>
    <div class="card mb-3"><div class="card-header">النقل المعيّن</div><div class="card-body">
      <?php foreach ($trans as $x): ?><div class="mb-1"><?= (int) $x['vehicles_count'] ?> × <?= e($x['name']) ?></div><?php endforeach; ?>
      <?php if (!$trans): ?><span class="text-muted">لم يتم تعيين مركبات بعد.</span><?php endif; ?></div></div>
    <?php if ($b['status'] === 'pending'): ?>
    <div class="d-flex gap-2">
      <a class="btn btn-primary" href="<?= e(url('visitor/booking_new.php?id=' . $id)) ?>">تعديل</a>
      <form method="post" data-confirm="هل تريد إلغاء هذا الحجز؟"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= $id ?>"><button class="btn btn-outline-danger">إلغاء الحجز</button></form>
    </div><?php endif; ?>
  </div>
</div>
<?php
    require ROOT_PATH . '/includes/footer.php';
    exit;
}

$st = $pdo->prepare('SELECT booking_id, booking_type, trip_type, start_date, end_date, num_people, status, created_at FROM bookings WHERE user_id = ? ORDER BY created_at DESC, booking_id DESC');
$st->execute([$uid]);
$rows = $st->fetchAll();
require ROOT_PATH . '/includes/header.php';
?>
<div class="d-flex align-items-center mb-3"><h1 class="h4 mb-0">حجوزاتي</h1><a class="btn btn-primary ms-auto" href="<?= e(url('visitor/booking_new.php')) ?>"><i class="bi bi-plus-lg"></i> حجز جديد</a></div>
<div class="card"><div class="table-responsive"><table class="table mb-0">
  <thead><tr><th>#</th><th>النوع</th><th>الرحلة</th><th>من</th><th>إلى</th><th>الأشخاص</th><th>الحالة</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $b): ?>
    <tr><td><?= (int) $b['booking_id'] ?></td><td><?= e(lbl('booking_type', $b['booking_type'])) ?></td><td><?= e(lbl('trip_type', $b['trip_type'])) ?></td>
      <td><?= e(fmt_date($b['start_date'])) ?></td><td><?= e(fmt_date($b['end_date'])) ?></td><td><?= (int) $b['num_people'] ?></td><td><?= badge('booking_status', $b['status']) ?></td>
      <td><a class="btn btn-sm btn-outline-primary" href="<?= e(url('visitor/bookings.php?id=' . (int) $b['booking_id'])) ?>">تفاصيل</a></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="8" class="empty">لا توجد حجوزات.</td></tr><?php endif; ?>
  </tbody></table></div></div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
