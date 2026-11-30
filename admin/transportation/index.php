<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_staff();
$pdo = db();
$staffId = current_user()['id'];
$errors = [];
$edit = null;
if (get('edit') !== '' && is_admin()) {
    $s = $pdo->prepare('SELECT * FROM transport WHERE transport_id = ?');
    $s->execute([(int) get('edit')]);
    $edit = $s->fetch() ?: null;
}
$v = $edit ?: ['type' => '', 'name' => '', 'capacity' => 4, 'total_count' => 1];

if (is_post()) {
    csrf_verify();
    $action = post('action');

    if ($action === 'assign') {                                  // staff: assign vehicles to a booking
        $msg = transport_assign((int) post('booking_id'), (int) post('transport_id'), (int) post('vehicles_count'), $staffId, post('notes'));
        $msg ? flash('danger', $msg) : flash('success', 'تم تعيين النقل للحجز.');
        redirect('admin/transportation/index.php');
    }
    if ($action === 'unassign') {
        transport_unassign((int) post('assignment_id')) ? flash('success', 'تم إلغاء التعيين.') : flash('danger', 'تعذّر الإلغاء.');
        redirect('admin/transportation/index.php');
    }

    require_admin();                                             // fleet management is admin-only
    if ($action === 'delete') {
        try {
            $pdo->prepare('DELETE FROM transport WHERE transport_id = ?')->execute([(int) post('transport_id')]);
            flash('success', 'تم حذف المركبة.');
        } catch (PDOException $ex) {
            flash('danger', 'لا يمكن حذف مركبة لها تعيينات.');
        }
        redirect('admin/transportation/index.php');
    }
    // save (create/update)
    $tid = (int) post('transport_id');
    $v = ['type' => post('type'), 'name' => post('name'), 'capacity' => (int) post('capacity'), 'total_count' => (int) post('total_count')];
    if (!isset(labels('vehicle_type')[$v['type']])) $errors['type'] = 'اختر النوع.';
    if (strlen_u($v['name']) < 3 || strlen_u($v['name']) > 80) $errors['name'] = 'الاسم من 3 إلى 80 حرفاً.';
    if ($v['capacity'] < 1 || $v['capacity'] > 100) $errors['capacity'] = '1–100.';
    if ($v['total_count'] < 0 || $v['total_count'] > 1000) $errors['total_count'] = '0–1000.';
    if (!$errors) {
        if ($tid > 0) {
            $u = $pdo->prepare('SELECT COALESCE(SUM(vehicles_count),0) FROM transport_assignments WHERE transport_id = ?');
            $u->execute([$tid]);
            $used = (int) $u->fetchColumn();
            if ($v['total_count'] < $used) {
                $errors['total_count'] = 'العدد أقل من المركبات المعيّنة حالياً (' . $used . ').';
            } else {
                $pdo->prepare('UPDATE transport SET type=?, name=?, capacity=?, total_count=?, available_count=? WHERE transport_id=?')
                    ->execute([$v['type'], $v['name'], $v['capacity'], $v['total_count'], $v['total_count'] - $used, $tid]);
                flash('success', 'تم تحديث المركبة.');
                redirect('admin/transportation/index.php');
            }
        } else {
            $pdo->prepare('INSERT INTO transport (type, name, capacity, total_count, available_count) VALUES (?,?,?,?,?)')
                ->execute([$v['type'], $v['name'], $v['capacity'], $v['total_count'], $v['total_count']]);
            flash('success', 'تمت إضافة المركبة.');
            redirect('admin/transportation/index.php');
        }
    }
    $edit = $tid > 0 ? ['transport_id' => $tid] : null;
}

$fleet = $pdo->query('SELECT * FROM transport ORDER BY type, name')->fetchAll();
$assignments = $pdo->query('SELECT ta.assignment_id, ta.booking_id, ta.vehicles_count, ta.assigned_at, t.name AS vehicle, u.name AS visitor, b.start_date, b.end_date, b.status
    FROM transport_assignments ta JOIN transport t ON t.transport_id = ta.transport_id JOIN bookings b ON b.booking_id = ta.booking_id JOIN users u ON u.user_id = b.user_id
    ORDER BY ta.assigned_at DESC LIMIT 200')->fetchAll();
$openBookings = $pdo->query('SELECT b.booking_id, CONCAT(\'#\', b.booking_id, \' — \', u.name, \' (\', b.start_date, \')\') AS t FROM bookings b JOIN users u ON u.user_id = b.user_id WHERE b.status IN (\'pending\',\'confirmed\',\'in_progress\') ORDER BY b.booking_id DESC')->fetchAll(PDO::FETCH_KEY_PAIR);
$vehOpts = $pdo->query('SELECT transport_id, CONCAT(name, " (المتاح ", available_count, ")") AS t FROM transport ORDER BY type, name')->fetchAll(PDO::FETCH_KEY_PAIR);

$pageTitle = 'إدارة النقل';
$area = 'admin';
$navActive = 'transport';
require ROOT_PATH . '/includes/header.php';
?>
<div class="row g-3 mb-3">
  <div class="<?= is_admin() ? 'col-lg-7' : 'col-12' ?>"><div class="card h-100"><div class="card-header">المركبات المتاحة</div><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>المركبة</th><th>النوع</th><th>السعة</th><th>الإجمالي</th><th>المتاح</th><th>معيّن</th><?php if (is_admin()): ?><th></th><?php endif; ?></tr></thead><tbody>
    <?php foreach ($fleet as $f): ?>
      <tr><td><?= e($f['name']) ?></td><td><?= e(lbl('vehicle_type', $f['type'])) ?></td><td><?= (int) $f['capacity'] ?></td><td><?= (int) $f['total_count'] ?></td><td><strong><?= (int) $f['available_count'] ?></strong></td><td><?= (int) $f['total_count'] - (int) $f['available_count'] ?></td>
      <?php if (is_admin()): ?><td class="text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="index.php?edit=<?= (int) $f['transport_id'] ?>">تعديل</a>
        <form method="post" class="d-inline" data-confirm="حذف المركبة؟"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="transport_id" value="<?= (int) $f['transport_id'] ?>"><button class="btn btn-sm btn-outline-danger">حذف</button></form></td><?php endif; ?></tr>
    <?php endforeach; ?>
    <?php if (!$fleet): ?><tr><td colspan="7" class="empty">لا توجد مركبات.</td></tr><?php endif; ?>
    </tbody></table></div></div></div>
  <?php if (is_admin()): ?>
  <div class="col-lg-5"><div class="card h-100"><div class="card-header"><?= $edit ? 'تعديل مركبة' : 'إضافة مركبة' ?></div><div class="card-body">
    <form method="post" class="needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="transport_id" value="<?= (int) ($edit['transport_id'] ?? 0) ?>">
      <div class="row g-2">
        <div class="col-6"><label class="form-label req" for="type">النوع</label><select class="form-select" id="type" name="type" required><?= options('vehicle_type', $v['type'], true) ?></select><?= err($errors, 'type') ?></div>
        <div class="col-6"><label class="form-label req" for="name">الاسم</label><input class="form-control" id="name" name="name" required maxlength="80" value="<?= e($v['name']) ?>"><?= err($errors, 'name') ?></div>
        <div class="col-6"><label class="form-label req" for="capacity">السعة (مقاعد)</label><input class="form-control" type="number" id="capacity" name="capacity" min="1" required value="<?= (int) $v['capacity'] ?>"><?= err($errors, 'capacity') ?></div>
        <div class="col-6"><label class="form-label req" for="total_count">إجمالي العدد</label><input class="form-control" type="number" id="total_count" name="total_count" min="0" required value="<?= (int) $v['total_count'] ?>"><?= err($errors, 'total_count') ?></div>
      </div>
      <div class="mt-3"><button class="btn btn-primary">حفظ</button> <?php if ($edit): ?><a class="btn btn-light" href="index.php">إلغاء</a><?php endif; ?></div>
    </form></div></div></div>
  <?php endif; ?>
</div>
<div class="row g-3">
  <div class="col-lg-4"><div class="card"><div class="card-header">تعيين مركبة لحجز</div><div class="card-body">
    <form method="post" class="needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="assign">
      <div class="mb-2"><label class="form-label req" for="booking_id">الحجز</label><select class="form-select" id="booking_id" name="booking_id" required><?= options_from($openBookings, null, true, 'اختر الحجز') ?></select></div>
      <div class="row g-2 mb-2"><div class="col-8"><label class="form-label req" for="transport_id">المركبة</label><select class="form-select" id="transport_id" name="transport_id" required><?= options_from($vehOpts, null, true, 'اختر') ?></select></div>
        <div class="col-4"><label class="form-label req" for="vehicles_count">العدد</label><input class="form-control" type="number" id="vehicles_count" name="vehicles_count" min="1" value="1" required></div></div>
      <div class="mb-3"><input class="form-control" name="notes" maxlength="255" placeholder="ملاحظات (اختياري)"></div>
      <button class="btn btn-teal">تعيين</button></form></div></div></div>
  <div class="col-lg-8"><div class="card"><div class="card-header">التعيينات الحالية</div><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>الحجز</th><th>الزائر</th><th>المركبة</th><th>العدد</th><th>الفترة</th><th>الحالة</th><th></th></tr></thead><tbody>
    <?php foreach ($assignments as $a): ?>
      <tr><td><a href="<?= e(url('admin/bookings/view.php?id=' . (int) $a['booking_id'])) ?>">#<?= (int) $a['booking_id'] ?></a></td><td><?= e($a['visitor']) ?></td><td><?= e($a['vehicle']) ?></td><td><?= (int) $a['vehicles_count'] ?></td><td><?= e(fmt_date($a['start_date'])) ?> → <?= e(fmt_date($a['end_date'])) ?></td><td><?= badge('booking_status', $a['status']) ?></td>
        <td><form method="post" data-confirm="إلغاء التعيين؟"><?= csrf_field() ?><input type="hidden" name="action" value="unassign"><input type="hidden" name="assignment_id" value="<?= (int) $a['assignment_id'] ?>"><button class="btn btn-sm btn-outline-danger">إلغاء</button></form></td></tr>
    <?php endforeach; ?>
    <?php if (!$assignments): ?><tr><td colspan="7" class="empty">لا توجد تعيينات.</td></tr><?php endif; ?>
    </tbody></table></div></div></div>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
