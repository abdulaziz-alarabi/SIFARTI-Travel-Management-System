<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_staff();
$pdo = db();
$staffId = current_user()['id'];
$id = (int) get('id');

$load = static function (int $id) use ($pdo) {
    $s = $pdo->prepare('SELECT b.*, u.name AS visitor_name, u.phone AS visitor_phone, u.nationality, h.name AS hotel_name, c.campaign_name, e.name AS employee_name
        FROM bookings b JOIN users u ON u.user_id = b.user_id LEFT JOIN hotels h ON h.hotel_id = b.hotel_id
        LEFT JOIN campaigns c ON c.campaign_code = b.campaign_code LEFT JOIN employees e ON e.employee_id = b.employee_id WHERE b.booking_id = ?');
    $s->execute([$id]);
    return $s->fetch();
};
$b = $load($id);
if (!$b) { flash('danger', 'الحجز غير موجود.'); redirect('admin/bookings/index.php'); }

if (is_post()) {
    csrf_verify();
    $action = post('action');
    $back = 'admin/bookings/view.php?id=' . $id;

    if ($action === 'status') {
        $new = post('status');
        if (!isset(labels('booking_status')[$new])) { flash('danger', 'حالة غير صالحة.'); redirect($back); }
        $pdo->prepare('UPDATE bookings SET status = ?, employee_id = ? WHERE booking_id = ?')->execute([$new, $staffId, $id]);
        if (in_array($new, ['cancelled', 'completed'], true)) transport_release_booking($id);
        flash('success', 'تم تحديث حالة الحجز.');
    } elseif ($action === 'add_room') {
        $roomId = (int) post('room_id'); $cnt = (int) post('rooms_count');
        $rs = post('start_date') ?: $b['start_date']; $re = post('end_date') ?: $b['end_date'];
        if ($b['status'] === 'cancelled') {
            flash('danger', 'لا يمكن تعيين غرف لحجز ملغي.');
        } elseif ($cnt < 1 || !valid_date($rs) || !valid_date($re) || $re < $rs) {
            flash('danger', 'بيانات الغرف أو التواريخ غير صالحة.');
        } else {
            $free = room_free($roomId, $rs, $re);
            if ($free < $cnt) {
                flash('danger', 'الغرف المتاحة في هذه الفترة: ' . $free . ' فقط.');
            } else {
                $pdo->prepare('INSERT INTO rooms_booking (booking_id, room_id, rooms_count, start_date, end_date) VALUES (?,?,?,?,?)')->execute([$id, $roomId, $cnt, $rs, $re]);
                flash('success', 'تم تعيين الغرف.');
            }
        }
    } elseif ($action === 'del_room') {
        $pdo->prepare('DELETE FROM rooms_booking WHERE room_booking_id = ? AND booking_id = ?')->execute([(int) post('room_booking_id'), $id]);
        flash('success', 'تم إلغاء تعيين الغرف.');
    } elseif ($action === 'add_transport') {
        $msg = transport_assign($id, (int) post('transport_id'), (int) post('vehicles_count'), $staffId, post('notes'));
        $msg ? flash('danger', $msg) : flash('success', 'تم تعيين النقل.');
    } elseif ($action === 'del_transport') {
        transport_unassign((int) post('assignment_id')) ? flash('success', 'تم إلغاء تعيين المركبة.') : flash('danger', 'تعذّر الإلغاء.');
    }
    redirect($back);
}

$r = $pdo->prepare('SELECT rb.*, ro.room_type, h.name AS hotel_name FROM rooms_booking rb JOIN rooms ro ON ro.room_id = rb.room_id JOIN hotels h ON h.hotel_id = ro.hotel_id WHERE rb.booking_id = ?');
$r->execute([$id]); $alloc = $r->fetchAll();
$t = $pdo->prepare('SELECT ta.*, t.name, t.type FROM transport_assignments ta JOIN transport t ON t.transport_id = ta.transport_id WHERE ta.booking_id = ?');
$t->execute([$id]); $assigned = $t->fetchAll();
$allRooms = $pdo->query('SELECT ro.room_id, CONCAT(h.name, " — ", ro.room_type) AS t, h.name, ro.room_type, ro.total_rooms FROM rooms ro JOIN hotels h ON h.hotel_id = ro.hotel_id ORDER BY h.name, ro.room_type')->fetchAll();
$roomOpts = [];
foreach ($allRooms as $x) { $roomOpts[$x['room_id']] = $x['name'] . ' — ' . lbl('room_type', $x['room_type']) . ' (' . room_free((int) $x['room_id'], $b['start_date'], $b['end_date']) . ' متاحة)'; }
$vehicles = $pdo->query('SELECT transport_id, CONCAT(name, " (المتاح ", available_count, ")") AS t FROM transport ORDER BY type, name')->fetchAll(PDO::FETCH_KEY_PAIR);

$pageTitle = 'الحجز #' . $id;
$area = 'admin';
$navActive = 'bookings';
require ROOT_PATH . '/includes/header.php';
?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
  <h2 class="h5 mb-0">حجز #<?= $id ?> <?= badge('booking_status', $b['status']) ?></h2>
  <div class="ms-auto d-flex gap-2"><a class="btn btn-outline-secondary" href="form.php?id=<?= $id ?>">تعديل البيانات</a><a class="btn btn-light" href="index.php">رجوع</a></div>
</div>
<div class="row g-3">
  <div class="col-lg-6">
    <div class="card mb-3"><div class="card-header">بيانات الحجز</div><div class="card-body"><dl class="row mb-0">
      <dt class="col-sm-4">الزائر</dt><dd class="col-sm-8"><a href="<?= e(url('admin/visitors/view.php?id=' . (int) $b['user_id'])) ?>"><?= e($b['visitor_name']) ?></a> (<?= e($b['nationality']) ?>)</dd>
      <dt class="col-sm-4">الجوال</dt><dd class="col-sm-8" dir="ltr"><?= e($b['phone']) ?></dd>
      <dt class="col-sm-4">النوع</dt><dd class="col-sm-8"><?= e(lbl('booking_type', $b['booking_type'])) ?> — <?= e(lbl('trip_type', $b['trip_type'])) ?></dd>
      <dt class="col-sm-4">الفترة</dt><dd class="col-sm-8"><?= e(fmt_date($b['start_date'])) ?> → <?= e(fmt_date($b['end_date'])) ?></dd>
      <dt class="col-sm-4">الأشخاص</dt><dd class="col-sm-8"><?= (int) $b['num_people'] ?></dd>
      <dt class="col-sm-4">الغرفة المطلوبة</dt><dd class="col-sm-8"><?= e(lbl('room_type', $b['room_type'])) ?></dd>
      <dt class="col-sm-4">النقل المطلوب</dt><dd class="col-sm-8"><?= e(lbl('transport_type', $b['transport_type'])) ?></dd>
      <dt class="col-sm-4">الفندق</dt><dd class="col-sm-8"><?= e($b['hotel_name'] ?? '—') ?></dd>
      <dt class="col-sm-4">الحملة</dt><dd class="col-sm-8"><?= e($b['campaign_name'] ?? '—') ?></dd>
      <dt class="col-sm-4">الموظف المسؤول</dt><dd class="col-sm-8"><?= e($b['employee_name'] ?? '—') ?></dd>
      <dt class="col-sm-4">خدمات إضافية</dt><dd class="col-sm-8"><?= e($b['extra_services'] ?? '—') ?></dd>
    </dl></div></div>
    <div class="card"><div class="card-header">تغيير الحالة</div><div class="card-body">
      <form method="post" class="d-flex gap-2"><?= csrf_field() ?><input type="hidden" name="action" value="status">
        <select class="form-select" name="status"><?= options('booking_status', $b['status']) ?></select><button class="btn btn-primary">تحديث</button></form>
      <div class="form-text">عند الإلغاء أو الإكمال تُعاد المركبات المعيّنة تلقائياً إلى المتاح.</div></div></div>
  </div>
  <div class="col-lg-6">
    <div class="card mb-3"><div class="card-header">تعيين الغرف</div><div class="card-body">
      <?php foreach ($alloc as $x): ?>
        <div class="d-flex align-items-center border-bottom py-2"><div><?= e($x['hotel_name']) ?> — <?= (int) $x['rooms_count'] ?> × <?= e(lbl('room_type', $x['room_type'])) ?><div class="small text-muted"><?= e(fmt_date($x['start_date'])) ?> → <?= e(fmt_date($x['end_date'])) ?></div></div>
          <form method="post" class="ms-auto" data-confirm="إلغاء تعيين هذه الغرف؟"><?= csrf_field() ?><input type="hidden" name="action" value="del_room"><input type="hidden" name="room_booking_id" value="<?= (int) $x['room_booking_id'] ?>"><button class="btn btn-sm btn-outline-danger">إزالة</button></form></div>
      <?php endforeach; ?>
      <?php if (!$alloc): ?><p class="text-muted">لا توجد غرف معيّنة.</p><?php endif; ?>
      <form method="post" class="row g-2 mt-2"><?= csrf_field() ?><input type="hidden" name="action" value="add_room">
        <div class="col-8"><select class="form-select" name="room_id" required><?= options_from($roomOpts, null, true, 'اختر الغرفة') ?></select></div>
        <div class="col-4"><input class="form-control" type="number" min="1" name="rooms_count" value="1" required aria-label="عدد الغرف"></div>
        <div class="col-6"><input class="form-control" type="date" name="start_date" value="<?= e($b['start_date']) ?>" aria-label="من"></div>
        <div class="col-6"><input class="form-control" type="date" name="end_date" value="<?= e($b['end_date']) ?>" aria-label="إلى"></div>
        <div class="col-12"><button class="btn btn-teal">تعيين الغرف</button></div></form></div></div>
    <div class="card"><div class="card-header">تعيين النقل</div><div class="card-body">
      <?php foreach ($assigned as $x): ?>
        <div class="d-flex align-items-center border-bottom py-2"><div><?= (int) $x['vehicles_count'] ?> × <?= e($x['name']) ?><div class="small text-muted"><?= e(fmt_date($x['assigned_at'])) ?></div></div>
          <form method="post" class="ms-auto" data-confirm="إلغاء تعيين هذه المركبات؟"><?= csrf_field() ?><input type="hidden" name="action" value="del_transport"><input type="hidden" name="assignment_id" value="<?= (int) $x['assignment_id'] ?>"><button class="btn btn-sm btn-outline-danger">إزالة</button></form></div>
      <?php endforeach; ?>
      <?php if (!$assigned): ?><p class="text-muted">لا توجد مركبات معيّنة.</p><?php endif; ?>
      <form method="post" class="row g-2 mt-2"><?= csrf_field() ?><input type="hidden" name="action" value="add_transport">
        <div class="col-8"><select class="form-select" name="transport_id" required><?= options_from($vehicles, null, true, 'اختر المركبة') ?></select></div>
        <div class="col-4"><input class="form-control" type="number" min="1" name="vehicles_count" value="1" required aria-label="العدد"></div>
        <div class="col-12"><input class="form-control" name="notes" maxlength="255" placeholder="ملاحظات (اختياري)"></div>
        <div class="col-12"><button class="btn btn-teal">تعيين النقل</button></div></form></div></div>
  </div>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
