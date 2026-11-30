<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_staff();
$pdo = db();

$from = get('from'); $to = get('to');
if (!valid_date($from)) $from = date('Y-01-01');
if (!valid_date($to))   $to   = date('Y-12-31');

$rep = static function (string $sql, array $args) use ($pdo): array { $s = $pdo->prepare($sql); $s->execute($args); return $s->fetchAll(); };
$range = [$from, $to];

$summary = $rep('SELECT COUNT(*) total, COALESCE(SUM(num_people),0) people, COALESCE(SUM(status=\'cancelled\'),0) cancelled, COALESCE(SUM(status=\'completed\'),0) completed FROM bookings WHERE start_date BETWEEN ? AND ?', $range)[0];
$byType   = $rep('SELECT booking_type k, COUNT(*) c, COALESCE(SUM(num_people),0) p FROM bookings WHERE start_date BETWEEN ? AND ? GROUP BY booking_type', $range);
$byStatus = $rep('SELECT status k, COUNT(*) c FROM bookings WHERE start_date BETWEEN ? AND ? GROUP BY status', $range);
$byMonth  = $rep('SELECT DATE_FORMAT(start_date, \'%Y-%m\') ym, COUNT(*) c FROM bookings WHERE start_date BETWEEN ? AND ? GROUP BY ym ORDER BY ym', $range);
$byNat    = $rep('SELECT u.nationality k, COUNT(*) c FROM bookings b JOIN users u ON u.user_id = b.user_id WHERE b.start_date BETWEEN ? AND ? GROUP BY u.nationality ORDER BY c DESC LIMIT 8', $range);
$byCamp   = $rep('SELECT c.campaign_name k, COUNT(b.booking_id) c, COALESCE(SUM(b.num_people),0) p FROM campaigns c LEFT JOIN bookings b ON b.campaign_code = c.campaign_code AND b.status <> \'cancelled\' GROUP BY c.id, c.campaign_name ORDER BY p DESC', []);
$complaintsByType = $rep('SELECT complaint_type k, COUNT(*) c FROM complaints WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY complaint_type', $range);
$fleetUse = $rep('SELECT name, total_count, available_count FROM transport ORDER BY type, name', []);

$monthLabels = array_column($byMonth, 'ym'); $monthData = array_map('intval', array_column($byMonth, 'c'));
$tl = []; $td = [];
foreach ($byType as $r) { $tl[] = lbl('booking_type', $r['k']); $td[] = (int) $r['c']; }
$js = json_encode(['months' => $monthLabels, 'monthly' => $monthData, 'sl' => array_map(fn($r) => lbl('booking_status', $r['k']), $byStatus), 'sd' => array_map(fn($r) => (int) $r['c'], $byStatus), 'tl' => $tl, 'td' => $td], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
$extraJs = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script><script>window.DASH=' . $js . ';</script><script src="' . e(url('assets/js/dashboard.js')) . '"></script>';

$pageTitle = 'التقارير';
$area = 'admin';
$navActive = 'reports';
require ROOT_PATH . '/includes/header.php';
?>
<form class="filter-bar row g-2 mb-3" method="get">
  <div class="col-md-3"><label class="form-label small mb-0" for="from">من تاريخ</label><input class="form-control" type="date" id="from" name="from" value="<?= e($from) ?>"></div>
  <div class="col-md-3"><label class="form-label small mb-0" for="to">إلى تاريخ</label><input class="form-control" type="date" id="to" name="to" value="<?= e($to) ?>"></div>
  <div class="col-md-6 d-flex align-items-end gap-2"><button class="btn btn-primary">عرض</button>
    <a class="btn btn-outline-success" href="export.php?from=<?= e($from) ?>&to=<?= e($to) ?>"><i class="bi bi-download"></i> تصدير الحجوزات CSV</a>
    <button type="button" class="btn btn-light ms-auto" onclick="window.print()"><i class="bi bi-printer"></i> طباعة</button></div>
</form>
<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3"><div class="stat"><div><div class="num"><?= (int) $summary['total'] ?></div><div class="lab">حجوزات الفترة</div></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat teal"><div><div class="num"><?= (int) $summary['people'] ?></div><div class="lab">إجمالي الأشخاص</div></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat amber"><div><div class="num"><?= (int) $summary['completed'] ?></div><div class="lab">مكتملة</div></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat rose"><div><div class="num"><?= (int) $summary['cancelled'] ?></div><div class="lab">ملغاة</div></div></div></div>
</div>
<div class="row g-3 mb-3">
  <div class="col-lg-8"><div class="card"><div class="card-header">الحجوزات حسب الشهر</div><div class="card-body"><div class="chart-box"><canvas id="chMonthly"></canvas></div></div></div></div>
  <div class="col-lg-4"><div class="card"><div class="card-header">حسب الحالة</div><div class="card-body"><div class="chart-box"><canvas id="chStatus"></canvas></div></div></div></div>
</div>
<div class="d-none"><canvas id="chType"></canvas></div>
<div class="row g-3">
  <div class="col-lg-4"><div class="card"><div class="card-header">حسب نوع الحجز</div><div class="table-responsive"><table class="table mb-0"><thead><tr><th>النوع</th><th>الحجوزات</th><th>الأشخاص</th></tr></thead><tbody>
    <?php foreach ($byType as $r): ?><tr><td><?= e(lbl('booking_type', $r['k'])) ?></td><td><?= (int) $r['c'] ?></td><td><?= (int) $r['p'] ?></td></tr><?php endforeach; ?>
    <?php if (!$byType): ?><tr><td colspan="3" class="empty">لا بيانات.</td></tr><?php endif; ?></tbody></table></div></div></div>
  <div class="col-lg-4"><div class="card"><div class="card-header">أعلى الجنسيات</div><div class="table-responsive"><table class="table mb-0"><thead><tr><th>الجنسية</th><th>الحجوزات</th></tr></thead><tbody>
    <?php foreach ($byNat as $r): ?><tr><td><?= e($r['k']) ?></td><td><?= (int) $r['c'] ?></td></tr><?php endforeach; ?>
    <?php if (!$byNat): ?><tr><td colspan="2" class="empty">لا بيانات.</td></tr><?php endif; ?></tbody></table></div></div></div>
  <div class="col-lg-4"><div class="card"><div class="card-header">الشكاوى حسب النوع</div><div class="table-responsive"><table class="table mb-0"><thead><tr><th>النوع</th><th>العدد</th></tr></thead><tbody>
    <?php foreach ($complaintsByType as $r): ?><tr><td><?= e(lbl('complaint_type', $r['k'])) ?></td><td><?= (int) $r['c'] ?></td></tr><?php endforeach; ?>
    <?php if (!$complaintsByType): ?><tr><td colspan="2" class="empty">لا بيانات.</td></tr><?php endif; ?></tbody></table></div></div></div>
  <div class="col-lg-7"><div class="card"><div class="card-header">أداء الحملات (غير الملغاة)</div><div class="table-responsive"><table class="table mb-0"><thead><tr><th>الحملة</th><th>الحجوزات</th><th>الأشخاص</th></tr></thead><tbody>
    <?php foreach ($byCamp as $r): ?><tr><td><?= e($r['k']) ?></td><td><?= (int) $r['c'] ?></td><td><?= (int) $r['p'] ?></td></tr><?php endforeach; ?></tbody></table></div></div></div>
  <div class="col-lg-5"><div class="card"><div class="card-header">استخدام النقل</div><div class="table-responsive"><table class="table mb-0"><thead><tr><th>المركبة</th><th>معيّن</th><th>الإجمالي</th></tr></thead><tbody>
    <?php foreach ($fleetUse as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= (int) $r['total_count'] - (int) $r['available_count'] ?></td><td><?= (int) $r['total_count'] ?></td></tr><?php endforeach; ?></tbody></table></div></div></div>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
