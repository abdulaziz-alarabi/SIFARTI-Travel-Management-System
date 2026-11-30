<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_staff();
$pdo = db();
$staffId = current_user()['id'];
$id = (int) get('id');
$rec = null;
if ($id > 0) {
    $s = $pdo->prepare('SELECT * FROM bookings WHERE booking_id = ?');
    $s->execute([$id]);
    $rec = $s->fetch();
    if (!$rec) { flash('danger', 'الحجز غير موجود.'); redirect('admin/bookings/index.php'); }
}
$errors = [];
$v = $rec ?: ['user_id' => (int) get('user_id'), 'status' => 'pending', 'booking_type' => '', 'trip_type' => 'individual', 'campaign_code' => '', 'hotel_id' => '',
    'num_people' => 1, 'start_date' => '', 'end_date' => '', 'room_type' => '', 'transport_type' => 'none', 'phone' => '', 'extra_services' => ''];

$visitors = $pdo->query('SELECT user_id, CONCAT(name, " — ", phone) AS t FROM users ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);

if (is_post()) {
    csrf_verify();
    $d = booking_input($_POST, $errors);
    $uid = (int) post('user_id');
    $status = post('status');
    if (!isset($visitors[$uid])) $errors['user_id'] = 'اختر الزائر.';
    if (!isset(labels('booking_status')[$status])) $errors['status'] = 'حالة غير صالحة.';
    $v = array_merge($v, $d, ['user_id' => $uid, 'status' => $status]);
    if (!$errors) {
        $cols = [$uid, $d['booking_type'], $d['trip_type'], $d['campaign_code'], $d['hotel_id'], $d['num_people'], $d['start_date'], $d['end_date'], $d['room_type'], $d['transport_type'], $d['phone'], $d['extra_services'] ?: null, $status, $staffId];
        if ($rec) {
            $pdo->prepare('UPDATE bookings SET user_id=?, booking_type=?, trip_type=?, campaign_code=?, hotel_id=?, num_people=?, start_date=?, end_date=?, room_type=?, transport_type=?, phone=?, extra_services=?, status=?, employee_id=? WHERE booking_id=?')
                ->execute(array_merge($cols, [$id]));
            if (in_array($status, ['cancelled', 'completed'], true)) transport_release_booking($id);
            flash('success', 'تم تحديث الحجز #' . $id);
            redirect('admin/bookings/view.php?id=' . $id);
        }
        $pdo->prepare('INSERT INTO bookings (user_id, booking_type, trip_type, campaign_code, hotel_id, num_people, start_date, end_date, room_type, transport_type, phone, extra_services, status, employee_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute($cols);
        $newId = (int) $pdo->lastInsertId();
        flash('success', 'تم إنشاء الحجز #' . $newId);
        redirect('admin/bookings/view.php?id=' . $newId);
    }
}
$hotels = lookup_hotels();
$camps  = lookup_campaigns();
$pageTitle = $rec ? 'تعديل الحجز #' . $id : 'حجز جديد';
$area = 'admin';
$navActive = 'bookings';
require ROOT_PATH . '/includes/header.php';
require ROOT_PATH . '/includes/booking_fields.php';
?>
<div class="card"><div class="card-body">
<form method="post" class="needs-validation" novalidate><?= csrf_field() ?>
  <div class="row g-3 mb-3">
    <div class="col-md-8"><label class="form-label req" for="user_id">الزائر</label><select class="form-select" id="user_id" name="user_id" required><?= options_from($visitors, $v['user_id'], true, '— اختر الزائر —') ?></select><?= err($errors, 'user_id') ?></div>
    <div class="col-md-4"><label class="form-label req" for="status">الحالة</label><select class="form-select" id="status" name="status" required><?= options('booking_status', $v['status']) ?></select><?= err($errors, 'status') ?></div>
  </div>
  <?php render_booking_fields($v, $errors, $hotels, $camps); ?>
  <div class="mt-4 d-flex gap-2"><button class="btn btn-primary">حفظ</button><a class="btn btn-light" href="index.php">إلغاء</a></div>
</form></div></div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
