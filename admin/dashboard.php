<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_staff();

$pdo = db();
$one = static fn(string $sql) => (int) $pdo->query($sql)->fetchColumn();

$totalBookings  = $one('SELECT COUNT(*) FROM bookings');
$totalVisitors  = $one('SELECT COUNT(*) FROM users');
$openComplaints = $one('SELECT COUNT(*) FROM complaints WHERE status IN (\'new\',\'in_review\')');
$pendingBookings = $one('SELECT COUNT(*) FROM bookings WHERE status = \'pending\'');
$totalHotels    = $one('SELECT COUNT(*) FROM hotels');
$totalRooms     = $one('SELECT COALESCE(SUM(total_rooms),0) FROM rooms');
$fleetTotal     = $one('SELECT COALESCE(SUM(total_count),0) FROM transport');
$fleetAvail     = $one('SELECT COALESCE(SUM(available_count),0) FROM transport');

// Bookings per month (by trip start date) for the current year
$monthly = array_fill(1, 12, 0);
foreach ($pdo->query('SELECT MONTH(start_date) m, COUNT(*) c FROM bookings WHERE YEAR(start_date) = YEAR(CURDATE()) GROUP BY MONTH(start_date)') as $r) {
    $monthly[(int) $r['m']] = (int) $r['c'];
}
$byStatus = $pdo->query('SELECT status, COUNT(*) c FROM bookings GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$byType   = $pdo->query('SELECT booking_type, COUNT(*) c FROM bookings GROUP BY booking_type')->fetchAll(PDO::FETCH_KEY_PAIR);

$latest = $pdo->query('SELECT b.booking_id, u.name, b.booking_type, b.start_date, b.num_people, b.status FROM bookings b JOIN users u ON u.user_id = b.user_id ORDER BY b.created_at DESC, b.booking_id DESC LIMIT 8')->fetchAll();

$hotelRows = $pdo->query(
    'SELECT h.hotel_id, h.name, h.city, COALESCE(SUM(r.total_rooms),0) AS total_rooms,
       (SELECT COALESCE(SUM(rb.rooms_count),0) FROM rooms_booking rb
          JOIN rooms r2 ON r2.room_id = rb.room_id JOIN bookings b ON b.booking_id = rb.booking_id
          WHERE r2.hotel_id = h.hotel_id AND b.status <> \'cancelled\' AND rb.start_date <= CURDATE() AND rb.end_date >= CURDATE()) AS occupied
     FROM hotels h LEFT JOIN rooms r ON r.hotel_id = h.hotel_id
     GROUP BY h.hotel_id, h.name, h.city ORDER BY h.name'
)->fetchAll();
$fleet = $pdo->query('SELECT name, type, total_count, available_count FROM transport ORDER BY type, name')->fetchAll();
$complaintStats = $pdo->query('SELECT status, COUNT(*) c FROM complaints GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);

$months = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
$statusLabels = []; $statusData = [];
foreach (labels('booking_status') as $k => $t) { $statusLabels[] = $t; $statusData[] = (int) ($byStatus[$k] ?? 0); }
$typeLabels = []; $typeData = [];
foreach (labels('booking_type') as $k => $t) { $typeLabels[] = $t; $typeData[] = (int) ($byType[$k] ?? 0); }

$js = json_encode(['months' => $months, 'monthly' => array_values($monthly), 'sl' => $statusLabels, 'sd' => $statusData, 'tl' => $typeLabels, 'td' => $typeData], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
$extraJs = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>'
    . '<script>window.DASH=' . $js . ';</script><script src="' . e(url('assets/js/dashboard.js')) . '"></script>';

$pageTitle = 'لوحة التحكم';
$area = 'admin';
$navActive = 'dashboard';
require ROOT_PATH . '/includes/header.php';
?>
<div class="row g-3 mb-3">
  <div class="col-6 col-xl-3"><div class="stat"><i class="bi bi-journal-check"></i><div><div class="num"><?= $totalBookings ?></div><div class="lab">إجمالي الحجوزات (<?= $pendingBookings ?> قيد المراجعة)</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat teal"><i class="bi bi-people"></i><div><div class="num"><?= $totalVisitors ?></div><div class="lab">إجمالي الزوار</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat rose"><i class="bi bi-chat-left-text"></i><div><div class="num"><?= $openComplaints ?></div><div class="lab">شكاوى مفتوحة</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat amber"><i class="bi bi-bus-front"></i><div><div class="num"><?= $fleetAvail ?> / <?= $fleetTotal ?></div><div class="lab">المركبات المتاحة</div></div></div></div>
</div>
<div class="row g-3 mb-3">
  <div class="col-lg-8"><div class="card h-100"><div class="card-header">الحجوزات حسب الشهر (<?= date('Y') ?>)</div><div class="card-body"><div class="chart-box"><canvas id="chMonthly"></canvas></div></div></div></div>
  <div class="col-lg-4"><div class="card h-100"><div class="card-header">توزيع الحجوزات حسب الحالة</div><div class="card-body"><div class="chart-box"><canvas id="chStatus"></canvas></div></div></div></div>
</div>
<div class="row g-3 mb-3">
  <div class="col-lg-7"><div class="card h-100"><div class="card-header d-flex">أحدث الحجوزات <a class="ms-auto small" href="<?= e(url('admin/bookings/index.php')) ?>">عرض الكل</a></div>
    <div class="table-responsive"><table class="table mb-0"><thead><tr><th>#</th><th>الزائر</th><th>النوع</th><th>البداية</th><th>الأشخاص</th><th>الحالة</th></tr></thead><tbody>
    <?php foreach ($latest as $b): ?><tr><td><a href="<?= e(url('admin/bookings/view.php?id=' . (int) $b['booking_id'])) ?>">#<?= (int) $b['booking_id'] ?></a></td><td><?= e($b['name']) ?></td><td><?= e(lbl('booking_type', $b['booking_type'])) ?></td><td><?= e(fmt_date($b['start_date'])) ?></td><td><?= (int) $b['num_people'] ?></td><td><?= badge('booking_status', $b['status']) ?></td></tr><?php endforeach; ?>
    <?php if (!$latest): ?><tr><td colspan="6" class="empty">لا توجد حجوزات.</td></tr><?php endif; ?>
    </tbody></table></div></div></div>
  <div class="col-lg-5"><div class="card h-100"><div class="card-header">الحجوزات حسب النوع</div><div class="card-body"><div class="chart-box"><canvas id="chType"></canvas></div></div></div></div>
</div>
<div class="row g-3">
  <div class="col-lg-7"><div class="card h-100"><div class="card-header">الفنادق وإشغال الغرف اليوم <span class="text-muted small">(<?= $totalHotels ?> فنادق · <?= $totalRooms ?> غرفة)</span></div>
    <div class="table-responsive"><table class="table mb-0"><thead><tr><th>الفندق</th><th>المدينة</th><th>الغرف</th><th>مشغولة</th><th>متاحة</th></tr></thead><tbody>
    <?php foreach ($hotelRows as $h): $free = max(0, (int) $h['total_rooms'] - (int) $h['occupied']); ?>
      <tr><td><?= e($h['name']) ?></td><td><?= e(lbl('city', $h['city'])) ?></td><td><?= (int) $h['total_rooms'] ?></td><td><?= (int) $h['occupied'] ?></td><td><?= $free ?></td></tr>
    <?php endforeach; ?></tbody></table></div></div></div>
  <div class="col-lg-5"><div class="card mb-3"><div class="card-header">النقل</div>
    <div class="table-responsive"><table class="table mb-0"><thead><tr><th>المركبة</th><th>الإجمالي</th><th>المتاح</th></tr></thead><tbody>
    <?php foreach ($fleet as $f): ?><tr><td><?= e($f['name']) ?></td><td><?= (int) $f['total_count'] ?></td><td><?= (int) $f['available_count'] ?></td></tr><?php endforeach; ?></tbody></table></div></div>
    <div class="card"><div class="card-header">إحصاءات الشكاوى</div><div class="card-body d-flex flex-wrap gap-2">
      <?php foreach (labels('complaint_status') as $k => $t): ?><span><?= badge('complaint_status', $k) ?> <strong><?= (int) ($complaintStats[$k] ?? 0) ?></strong></span><?php endforeach; ?></div></div>
  </div>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
