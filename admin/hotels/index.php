<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_staff();
$pdo = db();

if (is_post()) {
    csrf_verify();
    require_admin();
    try {
        $pdo->prepare('DELETE FROM hotels WHERE hotel_id = ?')->execute([(int) post('hotel_id')]);
        flash('success', 'تم حذف الفندق وغرفه.');
    } catch (PDOException $ex) {
        flash('danger', 'لا يمكن حذف الفندق لأن لغرفه تعيينات ضمن حجوزات.');
    }
    redirect('admin/hotels/index.php');
}

$q = get('q'); $city = get('city');
$where = []; $args = [];
if ($q !== '') { $where[] = '(h.name LIKE ? OR h.location LIKE ?)'; $args[] = "%$q%"; $args[] = "%$q%"; }
if (isset(labels('city')[$city])) { $where[] = 'h.city = ?'; $args[] = $city; }
$sql = 'SELECT h.*, COALESCE(SUM(r.total_rooms),0) AS total_rooms, COUNT(r.room_id) AS room_types,
          (SELECT COALESCE(SUM(rb.rooms_count),0) FROM rooms_booking rb JOIN rooms r2 ON r2.room_id = rb.room_id JOIN bookings b ON b.booking_id = rb.booking_id
            WHERE r2.hotel_id = h.hotel_id AND b.status <> \'cancelled\' AND rb.start_date <= CURDATE() AND rb.end_date >= CURDATE()) AS occupied
        FROM hotels h LEFT JOIN rooms r ON r.hotel_id = h.hotel_id' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . '
        GROUP BY h.hotel_id ORDER BY h.city, h.name';
$st = $pdo->prepare($sql);
$st->execute($args);
$rows = $st->fetchAll();

$pageTitle = 'الفنادق والغرف';
$area = 'admin';
$navActive = 'hotels';
require ROOT_PATH . '/includes/header.php';
?>
<form class="filter-bar row g-2 mb-3" method="get">
  <div class="col-md-5"><input class="form-control" name="q" placeholder="بحث باسم الفندق أو الموقع" value="<?= e($q) ?>"></div>
  <div class="col-md-3"><select class="form-select" name="city"><?= options('city', $city, true, 'كل المدن') ?></select></div>
  <div class="col-md-4 d-flex gap-2"><button class="btn btn-primary">تصفية</button><a class="btn btn-light" href="index.php">مسح</a>
    <?php if (is_admin()): ?><a class="btn btn-teal ms-auto" href="form.php"><i class="bi bi-plus-lg"></i> إضافة فندق</a><?php endif; ?></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
  <thead><tr><th>الفندق</th><th>المدينة</th><th>الموقع</th><th>النجوم</th><th>إجمالي الغرف</th><th>مشغولة اليوم</th><th>متاحة اليوم</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $h): ?>
    <tr><td><a href="rooms.php?hotel_id=<?= (int) $h['hotel_id'] ?>"><?= e($h['name']) ?></a></td><td><?= e(lbl('city', $h['city'])) ?></td><td><?= e($h['location']) ?></td><td><?= str_repeat('★', (int) $h['stars']) ?></td>
      <td><?= (int) $h['total_rooms'] ?></td><td><?= (int) $h['occupied'] ?></td><td><?= max(0, (int) $h['total_rooms'] - (int) $h['occupied']) ?></td>
      <td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="rooms.php?hotel_id=<?= (int) $h['hotel_id'] ?>">الغرف</a>
      <?php if (is_admin()): ?><a class="btn btn-sm btn-outline-secondary" href="form.php?id=<?= (int) $h['hotel_id'] ?>">تعديل</a>
        <form method="post" class="d-inline" data-confirm="حذف الفندق وكل غرفه؟"><?= csrf_field() ?><input type="hidden" name="hotel_id" value="<?= (int) $h['hotel_id'] ?>"><button class="btn btn-sm btn-outline-danger">حذف</button></form><?php endif; ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="8" class="empty">لا توجد فنادق.</td></tr><?php endif; ?>
  </tbody></table></div></div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
