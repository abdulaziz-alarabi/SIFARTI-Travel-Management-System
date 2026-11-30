<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_staff();
$pdo = db();
$id = (int) get('id');
$s = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
$s->execute([$id]);
$u = $s->fetch();
if (!$u) { flash('danger', 'الزائر غير موجود.'); redirect('admin/visitors/index.php'); }
$b = $pdo->prepare('SELECT booking_id, booking_type, start_date, end_date, num_people, status FROM bookings WHERE user_id = ? ORDER BY start_date DESC');
$b->execute([$id]); $bookings = $b->fetchAll();
$c = $pdo->prepare('SELECT complaint_id, complaint_type, status, created_at FROM complaints WHERE user_id = ? ORDER BY created_at DESC');
$c->execute([$id]); $complaints = $c->fetchAll();

$pageTitle = 'ملف الزائر: ' . $u['name'];
$area = 'admin';
$navActive = 'visitors';
require ROOT_PATH . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-4"><div class="card"><div class="card-body"><dl class="row mb-0">
    <dt class="col-5">الاسم</dt><dd class="col-7"><?= e($u['name']) ?></dd>
    <dt class="col-5">الجنسية</dt><dd class="col-7"><?= e($u['nationality']) ?></dd>
    <dt class="col-5">الجوال</dt><dd class="col-7" dir="ltr"><?= e($u['phone']) ?></dd>
    <dt class="col-5">المجموعة</dt><dd class="col-7"><?= e($u['group_number'] ?? '—') ?></dd>
    <dt class="col-5">التسجيل</dt><dd class="col-7"><?= e(fmt_date($u['created_at'])) ?></dd></dl>
    <a class="btn btn-outline-primary mt-3" href="form.php?id=<?= $id ?>">تعديل</a> <a class="btn btn-light mt-3" href="index.php">رجوع</a></div></div></div>
  <div class="col-lg-8">
    <div class="card mb-3"><div class="card-header">الحجوزات (<?= count($bookings) ?>)</div><div class="table-responsive"><table class="table mb-0"><thead><tr><th>#</th><th>النوع</th><th>من</th><th>إلى</th><th>الأشخاص</th><th>الحالة</th></tr></thead><tbody>
      <?php foreach ($bookings as $x): ?><tr><td><a href="<?= e(url('admin/bookings/view.php?id=' . (int) $x['booking_id'])) ?>">#<?= (int) $x['booking_id'] ?></a></td><td><?= e(lbl('booking_type', $x['booking_type'])) ?></td><td><?= e(fmt_date($x['start_date'])) ?></td><td><?= e(fmt_date($x['end_date'])) ?></td><td><?= (int) $x['num_people'] ?></td><td><?= badge('booking_status', $x['status']) ?></td></tr><?php endforeach; ?>
      <?php if (!$bookings): ?><tr><td colspan="6" class="empty">لا توجد حجوزات.</td></tr><?php endif; ?></tbody></table></div></div>
    <div class="card"><div class="card-header">الشكاوى (<?= count($complaints) ?>)</div><div class="table-responsive"><table class="table mb-0"><thead><tr><th>#</th><th>النوع</th><th>الحالة</th><th>التاريخ</th></tr></thead><tbody>
      <?php foreach ($complaints as $x): ?><tr><td><a href="<?= e(url('admin/complaints/view.php?id=' . (int) $x['complaint_id'])) ?>">#<?= (int) $x['complaint_id'] ?></a></td><td><?= e(lbl('complaint_type', $x['complaint_type'])) ?></td><td><?= badge('complaint_status', $x['status']) ?></td><td><?= e(fmt_date($x['created_at'])) ?></td></tr><?php endforeach; ?>
      <?php if (!$complaints): ?><tr><td colspan="4" class="empty">لا توجد شكاوى.</td></tr><?php endif; ?></tbody></table></div></div>
  </div>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
