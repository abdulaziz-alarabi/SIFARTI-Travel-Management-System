<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_admin();
$pdo = db();
$id = (int) get('id');
$rec = null;
if ($id > 0) {
    $s = $pdo->prepare('SELECT * FROM campaigns WHERE id = ?');
    $s->execute([$id]);
    $rec = $s->fetch();
    if (!$rec) { flash('danger', 'الحملة غير موجودة.'); redirect('admin/campaigns/index.php'); }
}
$errors = [];
$v = $rec ?: ['campaign_code' => '', 'campaign_name' => '', 'trip_type' => '', 'capacity' => 50, 'employee_id' => '', 'notes' => '', 'madinah_hotel_id' => '', 'makkah_hotel_id' => '', 'start_date' => '', 'end_date' => '', 'status' => 'planned'];
$emps = $pdo->query('SELECT employee_id, name FROM employees WHERE is_active = 1 ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);
$mad = $pdo->query('SELECT hotel_id, name FROM hotels WHERE city = \'madinah\' ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);
$mak = $pdo->query('SELECT hotel_id, name FROM hotels WHERE city = \'makkah\' ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);

if (is_post()) {
    csrf_verify();
    $v = ['campaign_code' => strtoupper(post('campaign_code')), 'campaign_name' => post('campaign_name'), 'trip_type' => post('trip_type'), 'capacity' => (int) post('capacity'),
        'employee_id' => post('employee_id'), 'notes' => post('notes'), 'madinah_hotel_id' => post('madinah_hotel_id'), 'makkah_hotel_id' => post('makkah_hotel_id'),
        'start_date' => post('start_date'), 'end_date' => post('end_date'), 'status' => post('status')];
    if (!preg_match('/^[A-Z0-9\-]{3,30}$/', $v['campaign_code'])) $errors['campaign_code'] = 'الرمز: 3–30 حرفاً إنجليزياً/أرقاماً/شرطة.';
    if (strlen_u($v['campaign_name']) < 3 || strlen_u($v['campaign_name']) > 150) $errors['campaign_name'] = 'اسم الحملة من 3 إلى 150 حرفاً.';
    if (!isset(labels('booking_type')[$v['trip_type']])) $errors['trip_type'] = 'اختر نوع الرحلة.';
    if ($v['capacity'] < 1 || $v['capacity'] > 5000) $errors['capacity'] = 'السعة 1–5000.';
    if (!valid_date($v['start_date'])) $errors['start_date'] = 'تاريخ غير صالح.';
    if (!valid_date($v['end_date'])) $errors['end_date'] = 'تاريخ غير صالح.';
    if (!isset($errors['start_date']) && !isset($errors['end_date']) && $v['end_date'] < $v['start_date']) $errors['end_date'] = 'النهاية قبل البداية.';
    if (!isset(labels('campaign_status')[$v['status']])) $errors['status'] = 'حالة غير صالحة.';
    if ($v['employee_id'] !== '' && !isset($emps[(int) $v['employee_id']])) $errors['employee_id'] = 'موظف غير صالح.';
    if ($v['madinah_hotel_id'] !== '' && !isset($mad[(int) $v['madinah_hotel_id']])) $errors['madinah_hotel_id'] = 'فندق غير صالح.';
    if ($v['makkah_hotel_id'] !== '' && !isset($mak[(int) $v['makkah_hotel_id']])) $errors['makkah_hotel_id'] = 'فندق غير صالح.';
    if (strlen_u($v['notes']) > 2000) $errors['notes'] = 'الملاحظات طويلة.';
    if (!$errors) {
        $d = $pdo->prepare('SELECT 1 FROM campaigns WHERE campaign_code = ? AND id <> ?');
        $d->execute([$v['campaign_code'], $id]);
        if ($d->fetchColumn()) $errors['campaign_code'] = 'الرمز مستخدم مسبقاً.';
    }
    if (!$errors) {
        $vals = [$v['campaign_code'], $v['campaign_name'], $v['trip_type'], $v['capacity'], $v['employee_id'] !== '' ? (int) $v['employee_id'] : null, $v['notes'] !== '' ? $v['notes'] : null,
            $v['madinah_hotel_id'] !== '' ? (int) $v['madinah_hotel_id'] : null, $v['makkah_hotel_id'] !== '' ? (int) $v['makkah_hotel_id'] : null, $v['start_date'], $v['end_date'], $v['status']];
        if ($rec) {
            $pdo->prepare('UPDATE campaigns SET campaign_code=?, campaign_name=?, trip_type=?, capacity=?, employee_id=?, notes=?, madinah_hotel_id=?, makkah_hotel_id=?, start_date=?, end_date=?, status=? WHERE id=?')->execute(array_merge($vals, [$id]));
            flash('success', 'تم تحديث الحملة.');
        } else {
            $pdo->prepare('INSERT INTO campaigns (campaign_code, campaign_name, trip_type, capacity, employee_id, notes, madinah_hotel_id, makkah_hotel_id, start_date, end_date, status) VALUES (?,?,?,?,?,?,?,?,?,?,?)')->execute($vals);
            flash('success', 'تمت إضافة الحملة.');
        }
        redirect('admin/campaigns/index.php');
    }
}
$pageTitle = $rec ? 'تعديل حملة' : 'حملة جديدة';
$area = 'admin';
$navActive = 'campaigns';
require ROOT_PATH . '/includes/header.php';
?>
<div class="card" style="max-width:900px"><div class="card-body">
<form method="post" class="needs-validation" novalidate><?= csrf_field() ?>
  <div class="row g-3">
    <div class="col-md-4"><label class="form-label req" for="campaign_code">رمز الحملة</label><input class="form-control" id="campaign_code" name="campaign_code" dir="ltr" required maxlength="30" value="<?= e($v['campaign_code']) ?>"><?= err($errors, 'campaign_code') ?></div>
    <div class="col-md-8"><label class="form-label req" for="campaign_name">اسم الحملة</label><input class="form-control" id="campaign_name" name="campaign_name" required maxlength="150" value="<?= e($v['campaign_name']) ?>"><?= err($errors, 'campaign_name') ?></div>
    <div class="col-md-4"><label class="form-label req" for="trip_type">نوع الرحلة</label><select class="form-select" id="trip_type" name="trip_type" required><?= options('booking_type', $v['trip_type'], true) ?></select><?= err($errors, 'trip_type') ?></div>
    <div class="col-md-4"><label class="form-label req" for="capacity">الطاقة الاستيعابية</label><input class="form-control" type="number" id="capacity" name="capacity" min="1" required value="<?= (int) $v['capacity'] ?>"><?= err($errors, 'capacity') ?></div>
    <div class="col-md-4"><label class="form-label req" for="status">الحالة</label><select class="form-select" id="status" name="status" required><?= options('campaign_status', $v['status']) ?></select><?= err($errors, 'status') ?></div>
    <div class="col-md-6"><label class="form-label req" for="start_date">البداية</label><input class="form-control" type="date" id="start_date" name="start_date" data-start="#end_date" required value="<?= e($v['start_date']) ?>"><?= err($errors, 'start_date') ?></div>
    <div class="col-md-6"><label class="form-label req" for="end_date">النهاية</label><input class="form-control" type="date" id="end_date" name="end_date" required value="<?= e($v['end_date']) ?>"><?= err($errors, 'end_date') ?></div>
    <div class="col-md-4"><label class="form-label" for="employee_id">الموظف المسؤول</label><select class="form-select" id="employee_id" name="employee_id"><?= options_from($emps, $v['employee_id'], true, '—') ?></select><?= err($errors, 'employee_id') ?></div>
    <div class="col-md-4"><label class="form-label" for="madinah_hotel_id">فندق المدينة</label><select class="form-select" id="madinah_hotel_id" name="madinah_hotel_id"><?= options_from($mad, $v['madinah_hotel_id'], true, '—') ?></select><?= err($errors, 'madinah_hotel_id') ?></div>
    <div class="col-md-4"><label class="form-label" for="makkah_hotel_id">فندق مكة</label><select class="form-select" id="makkah_hotel_id" name="makkah_hotel_id"><?= options_from($mak, $v['makkah_hotel_id'], true, '—') ?></select><?= err($errors, 'makkah_hotel_id') ?></div>
    <div class="col-12"><label class="form-label" for="notes">ملاحظات</label><textarea class="form-control" rows="3" id="notes" name="notes" maxlength="2000"><?= e($v['notes'] ?? '') ?></textarea><?= err($errors, 'notes') ?></div>
  </div>
  <div class="mt-4 d-flex gap-2"><button class="btn btn-primary">حفظ</button><a class="btn btn-light" href="index.php">إلغاء</a></div>
</form></div></div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
