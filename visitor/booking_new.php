<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_visitor();

$uid  = current_user()['id'];
$pdo  = db();
$id   = (int) get('id');
$edit = null;

if ($id > 0) {
    $s = $pdo->prepare('SELECT * FROM bookings WHERE booking_id = ? AND user_id = ?'); // ownership check
    $s->execute([$id, $uid]);
    $edit = $s->fetch();
    if (!$edit) { flash('danger', 'الحجز غير موجود.'); redirect('visitor/bookings.php'); }
    if ($edit['status'] !== 'pending') { flash('warning', 'يمكن تعديل الحجوزات قيد المراجعة فقط.'); redirect('visitor/bookings.php?id=' . $id); }
}

$errors = [];
$v = $edit ?: ['booking_type' => '', 'trip_type' => 'individual', 'campaign_code' => '', 'hotel_id' => '', 'num_people' => 1,
    'start_date' => '', 'end_date' => '', 'room_type' => '', 'transport_type' => 'none', 'phone' => '', 'extra_services' => ''];
if (!$edit) {
    $p = $pdo->prepare('SELECT phone FROM users WHERE user_id = ?'); $p->execute([$uid]);
    $v['phone'] = (string) $p->fetchColumn();
}

if (is_post()) {
    csrf_verify();
    $d = booking_input($_POST, $errors);
    $v = array_merge($v, $d);
    if ($d['start_date'] !== '' && $d['start_date'] < date('Y-m-d') && !$edit) $errors['start_date'] = 'لا يمكن الحجز بتاريخ سابق.';
    if (!$errors) {
        if ($edit) {
            $pdo->prepare('UPDATE bookings SET booking_type=?, trip_type=?, campaign_code=?, hotel_id=?, num_people=?, start_date=?, end_date=?, room_type=?, transport_type=?, phone=?, extra_services=? WHERE booking_id=? AND user_id=? AND status=\'pending\'')
                ->execute([$d['booking_type'], $d['trip_type'], $d['campaign_code'], $d['hotel_id'], $d['num_people'], $d['start_date'], $d['end_date'], $d['room_type'], $d['transport_type'], $d['phone'], $d['extra_services'] ?: null, $id, $uid]);
            flash('success', 'تم تحديث الحجز.');
            redirect('visitor/bookings.php?id=' . $id);
        }
        $pdo->prepare('INSERT INTO bookings (user_id, booking_type, trip_type, campaign_code, hotel_id, num_people, start_date, end_date, room_type, transport_type, phone, extra_services, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,\'pending\')')
            ->execute([$uid, $d['booking_type'], $d['trip_type'], $d['campaign_code'], $d['hotel_id'], $d['num_people'], $d['start_date'], $d['end_date'], $d['room_type'], $d['transport_type'], $d['phone'], $d['extra_services'] ?: null]);
        flash('success', 'تم إرسال طلب الحجز رقم #' . $pdo->lastInsertId() . ' وسيتم مراجعته من الموظفين.');
        redirect('visitor/bookings.php');
    }
}

$hotels = lookup_hotels();
$camps  = lookup_campaigns();
$pageTitle = $edit ? 'تعديل الحجز #' . $id : 'حجز جديد';
$area = 'visitor';
$navActive = 'booking_new.php';
require ROOT_PATH . '/includes/header.php';
require ROOT_PATH . '/includes/booking_fields.php';
?>
<h1 class="h4 mb-3"><?= e($pageTitle) ?></h1>
<div class="card"><div class="card-body">
  <form method="post" class="needs-validation" novalidate>
    <?= csrf_field() ?>
    <?php render_booking_fields($v, $errors, $hotels, $camps); ?>
    <div class="mt-4 d-flex gap-2"><button class="btn btn-primary"><?= $edit ? 'حفظ التعديلات' : 'إرسال طلب الحجز' ?></button>
      <a class="btn btn-light" href="<?= e(url('visitor/bookings.php')) ?>">إلغاء</a></div>
  </form>
</div></div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
