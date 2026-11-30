<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_staff();
$pdo = db();

if (is_post()) {
    csrf_verify();
    require_admin();
    $pdo->prepare('DELETE FROM campaigns WHERE id = ?')->execute([(int) post('id')]);   // bookings.campaign_code is SET NULL
    flash('success', 'تم حذف الحملة.');
    redirect('admin/campaigns/index.php');
}
$q = get('q'); $status = get('status');
$where = []; $args = [];
if ($q !== '') { $where[] = '(c.campaign_name LIKE ? OR c.campaign_code LIKE ?)'; $args[] = "%$q%"; $args[] = "%$q%"; }
if (isset(labels('campaign_status')[$status])) { $where[] = 'c.status = ?'; $args[] = $status; }
$st = $pdo->prepare('SELECT c.*, e.name AS employee_name, hm.name AS madinah_hotel, hk.name AS makkah_hotel,
    (SELECT COALESCE(SUM(b.num_people),0) FROM bookings b WHERE b.campaign_code = c.campaign_code AND b.status <> \'cancelled\') AS booked
    FROM campaigns c LEFT JOIN employees e ON e.employee_id = c.employee_id LEFT JOIN hotels hm ON hm.hotel_id = c.madinah_hotel_id LEFT JOIN hotels hk ON hk.hotel_id = c.makkah_hotel_id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY c.start_date DESC');
$st->execute($args);
$rows = $st->fetchAll();

$pageTitle = 'إدارة الحملات';
$area = 'admin';
$navActive = 'campaigns';
require ROOT_PATH . '/includes/header.php';
?>
<form class="filter-bar row g-2 mb-3" method="get">
  <div class="col-md-5"><input class="form-control" name="q" placeholder="بحث باسم الحملة أو رمزها" value="<?= e($q) ?>"></div>
  <div class="col-md-3"><select class="form-select" name="status"><?= options('campaign_status', $status, true, 'كل الحالات') ?></select></div>
  <div class="col-md-4 d-flex gap-2"><button class="btn btn-primary">تصفية</button><a class="btn btn-light" href="index.php">مسح</a>
    <?php if (is_admin()): ?><a class="btn btn-teal ms-auto" href="form.php"><i class="bi bi-plus-lg"></i> حملة جديدة</a><?php endif; ?></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
  <thead><tr><th>الرمز</th><th>الحملة</th><th>النوع</th><th>الفترة</th><th>الطاقة</th><th>المحجوز</th><th>فندق المدينة</th><th>فندق مكة</th><th>المسؤول</th><th>الحالة</th><?php if (is_admin()): ?><th></th><?php endif; ?></tr></thead><tbody>
  <?php foreach ($rows as $c): ?>
    <tr><td><code><?= e($c['campaign_code']) ?></code></td><td title="<?= e($c['notes'] ?? '') ?>"><?= e($c['campaign_name']) ?></td><td><?= e(lbl('booking_type', $c['trip_type'])) ?></td>
      <td><?= e(fmt_date($c['start_date'])) ?> → <?= e(fmt_date($c['end_date'])) ?></td><td><?= (int) $c['capacity'] ?></td><td><?= (int) $c['booked'] ?></td>
      <td><?= e($c['madinah_hotel'] ?? '—') ?></td><td><?= e($c['makkah_hotel'] ?? '—') ?></td><td><?= e($c['employee_name'] ?? '—') ?></td><td><?= badge('campaign_status', $c['status']) ?></td>
      <?php if (is_admin()): ?><td class="text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="form.php?id=<?= (int) $c['id'] ?>">تعديل</a>
        <form method="post" class="d-inline" data-confirm="حذف الحملة؟ (تبقى الحجوزات دون حملة)"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><button class="btn btn-sm btn-outline-danger">حذف</button></form></td><?php endif; ?></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="11" class="empty">لا توجد حملات.</td></tr><?php endif; ?>
  </tbody></table></div></div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
