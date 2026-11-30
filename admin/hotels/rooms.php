<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_staff();
$pdo = db();
$hid = (int) get('hotel_id');
$h = $pdo->prepare('SELECT * FROM hotels WHERE hotel_id = ?');
$h->execute([$hid]);
$hotel = $h->fetch();
if (!$hotel) { flash('danger', 'الفندق غير موجود.'); redirect('admin/hotels/index.php'); }

$errors = [];
$edit = null;
if (get('edit') !== '') {
    $s = $pdo->prepare('SELECT * FROM rooms WHERE room_id = ? AND hotel_id = ?');
    $s->execute([(int) get('edit'), $hid]);
    $edit = $s->fetch() ?: null;
}
$v = $edit ?: ['room_type' => '', 'beds' => 2, 'capacity' => 2, 'total_rooms' => 1];

if (is_post()) {
    csrf_verify();
    require_admin();                                       // room management is admin-only
    $action = post('action');
    if ($action === 'delete') {
        try {
            $pdo->prepare('DELETE FROM rooms WHERE room_id = ? AND hotel_id = ?')->execute([(int) post('room_id'), $hid]);
            flash('success', 'تم حذف نوع الغرفة.');
        } catch (PDOException $ex) {
            flash('danger', 'لا يمكن حذف نوع غرفة مرتبط بحجوزات.');
        }
        redirect('admin/hotels/rooms.php?hotel_id=' . $hid);
    }
    $v = ['room_type' => post('room_type'), 'beds' => (int) post('beds'), 'capacity' => (int) post('capacity'), 'total_rooms' => (int) post('total_rooms')];
    $rid = (int) post('room_id');
    if (!isset(labels('room_type')[$v['room_type']])) $errors['room_type'] = 'اختر النوع.';
    if ($v['beds'] < 1 || $v['beds'] > 20) $errors['beds'] = '1–20.';
    if ($v['capacity'] < 1 || $v['capacity'] > 30) $errors['capacity'] = '1–30.';
    if ($v['total_rooms'] < 1 || $v['total_rooms'] > 5000) $errors['total_rooms'] = '1–5000.';
    if (!$errors) {
        $d = $pdo->prepare('SELECT 1 FROM rooms WHERE hotel_id = ? AND room_type = ? AND room_id <> ?');
        $d->execute([$hid, $v['room_type'], $rid]);
        if ($d->fetchColumn()) $errors['room_type'] = 'هذا النوع موجود مسبقاً لهذا الفندق (عدّل الكمية بدلاً من ذلك).';
    }
    if (!$errors) {
        if ($rid > 0) {
            $pdo->prepare('UPDATE rooms SET room_type=?, beds=?, capacity=?, total_rooms=? WHERE room_id=? AND hotel_id=?')->execute([$v['room_type'], $v['beds'], $v['capacity'], $v['total_rooms'], $rid, $hid]);
            flash('success', 'تم تحديث الغرف.');
        } else {
            $pdo->prepare('INSERT INTO rooms (hotel_id, room_type, beds, capacity, total_rooms) VALUES (?,?,?,?,?)')->execute([$hid, $v['room_type'], $v['beds'], $v['capacity'], $v['total_rooms']]);
            flash('success', 'تمت إضافة نوع الغرفة.');
        }
        redirect('admin/hotels/rooms.php?hotel_id=' . $hid);
    }
    $edit = $rid > 0 ? ['room_id' => $rid] : null;
}

$rooms = $pdo->prepare(
    'SELECT r.*, (SELECT COALESCE(SUM(rb.rooms_count),0) FROM rooms_booking rb JOIN bookings b ON b.booking_id = rb.booking_id
        WHERE rb.room_id = r.room_id AND b.status <> \'cancelled\' AND rb.start_date <= CURDATE() AND rb.end_date >= CURDATE()) AS occupied
     FROM rooms r WHERE r.hotel_id = ? ORDER BY r.capacity'
);
$rooms->execute([$hid]);
$rooms = $rooms->fetchAll();

$pageTitle = 'غرف: ' . $hotel['name'];
$area = 'admin';
$navActive = 'hotels';
require ROOT_PATH . '/includes/header.php';
?>
<div class="d-flex mb-3"><div><span class="text-muted"><?= e(lbl('city', $hotel['city'])) ?> · <?= e($hotel['location']) ?></span> <?= str_repeat('★', (int) $hotel['stars']) ?></div><a class="btn btn-light ms-auto" href="index.php">رجوع للفنادق</a></div>
<div class="row g-3">
  <div class="<?= is_admin() ? 'col-lg-8' : 'col-12' ?>"><div class="card"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>النوع</th><th>الأسرّة</th><th>السعة</th><th>الإجمالي</th><th>مشغولة اليوم</th><th>متاحة اليوم</th><?php if (is_admin()): ?><th></th><?php endif; ?></tr></thead><tbody>
    <?php foreach ($rooms as $r): ?>
      <tr><td><?= e(lbl('room_type', $r['room_type'])) ?></td><td><?= (int) $r['beds'] ?></td><td><?= (int) $r['capacity'] ?></td><td><?= (int) $r['total_rooms'] ?></td><td><?= (int) $r['occupied'] ?></td><td><?= max(0, (int) $r['total_rooms'] - (int) $r['occupied']) ?></td>
      <?php if (is_admin()): ?><td class="text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="rooms.php?hotel_id=<?= $hid ?>&edit=<?= (int) $r['room_id'] ?>">تعديل</a>
        <form method="post" class="d-inline" data-confirm="حذف هذا النوع؟"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="room_id" value="<?= (int) $r['room_id'] ?>"><button class="btn btn-sm btn-outline-danger">حذف</button></form></td><?php endif; ?></tr>
    <?php endforeach; ?>
    <?php if (!$rooms): ?><tr><td colspan="7" class="empty">لا توجد غرف لهذا الفندق بعد.</td></tr><?php endif; ?>
    </tbody></table></div></div></div>
  <?php if (is_admin()): ?>
  <div class="col-lg-4"><div class="card"><div class="card-header"><?= $edit ? 'تعديل نوع الغرفة' : 'إضافة نوع غرفة' ?></div><div class="card-body">
    <form method="post" class="needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="room_id" value="<?= (int) ($edit['room_id'] ?? 0) ?>">
      <div class="mb-3"><label class="form-label req" for="room_type">النوع</label><select class="form-select" id="room_type" name="room_type" required><?= options('room_type', $v['room_type'], true) ?></select><?= err($errors, 'room_type') ?></div>
      <div class="row g-2 mb-3">
        <div class="col-4"><label class="form-label req" for="beds">الأسرّة</label><input class="form-control" type="number" id="beds" name="beds" min="1" max="20" required value="<?= (int) $v['beds'] ?>"><?= err($errors, 'beds') ?></div>
        <div class="col-4"><label class="form-label req" for="capacity">السعة</label><input class="form-control" type="number" id="capacity" name="capacity" min="1" max="30" required value="<?= (int) $v['capacity'] ?>"><?= err($errors, 'capacity') ?></div>
        <div class="col-4"><label class="form-label req" for="total_rooms">العدد</label><input class="form-control" type="number" id="total_rooms" name="total_rooms" min="1" required value="<?= (int) $v['total_rooms'] ?>"><?= err($errors, 'total_rooms') ?></div>
      </div>
      <button class="btn btn-primary">حفظ</button> <?php if ($edit): ?><a class="btn btn-light" href="rooms.php?hotel_id=<?= $hid ?>">إلغاء</a><?php endif; ?>
    </form></div></div></div>
  <?php endif; ?>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
