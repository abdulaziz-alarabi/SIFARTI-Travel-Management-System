<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_staff();
$pdo = db();

if (is_post()) {                                       // delete (admin only)
    csrf_verify();
    require_admin();
    $id = (int) post('booking_id');
    transport_release_booking($id);                    // give vehicles back before cascade delete
    $pdo->prepare('DELETE FROM bookings WHERE booking_id = ?')->execute([$id]);
    flash('success', 'تم حذف الحجز.');
    redirect('admin/bookings/index.php');
}

$q = get('q'); $status = get('status'); $type = get('type');
$where = []; $args = [];
if ($q !== '') {
    $where[] = '(u.name LIKE ? OR u.phone LIKE ? OR b.booking_id = ?)';
    $args[] = '%' . $q . '%'; $args[] = '%' . $q . '%'; $args[] = (int) $q;
}
if (isset(labels('booking_status')[$status])) { $where[] = 'b.status = ?'; $args[] = $status; }
if (isset(labels('booking_type')[$type]))     { $where[] = 'b.booking_type = ?'; $args[] = $type; }
$sql = 'SELECT b.*, u.name AS visitor_name FROM bookings b JOIN users u ON u.user_id = b.user_id'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY b.created_at DESC, b.booking_id DESC LIMIT 500';
$st = $pdo->prepare($sql);
$st->execute($args);
$rows = $st->fetchAll();

$pageTitle = 'إدارة الحجوزات';
$area = 'admin';
$navActive = 'bookings';
require ROOT_PATH . '/includes/header.php';
?>
<form class="filter-bar row g-2 mb-3" method="get">
  <div class="col-md-4"><input class="form-control" name="q" placeholder="بحث باسم الزائر أو جواله أو رقم الحجز" value="<?= e($q) ?>"></div>
  <div class="col-md-2"><select class="form-select" name="status"><?= options('booking_status', $status, true, 'كل الحالات') ?></select></div>
  <div class="col-md-2"><select class="form-select" name="type"><?= options('booking_type', $type, true, 'كل الأنواع') ?></select></div>
  <div class="col-md-4 d-flex gap-2"><button class="btn btn-primary">تصفية</button><a class="btn btn-light" href="index.php">مسح</a><a class="btn btn-teal ms-auto" href="form.php"><i class="bi bi-plus-lg"></i> حجز جديد</a></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
  <thead><tr><th>#</th><th>الزائر</th><th>النوع</th><th>الرحلة</th><th>من</th><th>إلى</th><th>الأشخاص</th><th>الحالة</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $b): ?>
    <tr><td><?= (int) $b['booking_id'] ?></td><td><?= e($b['visitor_name']) ?></td><td><?= e(lbl('booking_type', $b['booking_type'])) ?></td><td><?= e(lbl('trip_type', $b['trip_type'])) ?></td>
      <td><?= e(fmt_date($b['start_date'])) ?></td><td><?= e(fmt_date($b['end_date'])) ?></td><td><?= (int) $b['num_people'] ?></td><td><?= badge('booking_status', $b['status']) ?></td>
      <td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="view.php?id=<?= (int) $b['booking_id'] ?>">عرض</a> <a class="btn btn-sm btn-outline-secondary" href="form.php?id=<?= (int) $b['booking_id'] ?>">تعديل</a>
      <?php if (is_admin()): ?><form method="post" class="d-inline" data-confirm="حذف الحجز نهائياً؟"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $b['booking_id'] ?>"><button class="btn btn-sm btn-outline-danger">حذف</button></form><?php endif; ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="9" class="empty">لا توجد حجوزات مطابقة.</td></tr><?php endif; ?>
  </tbody></table></div></div>
<div class="small text-muted mt-2"><?= count($rows) ?> نتيجة</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
