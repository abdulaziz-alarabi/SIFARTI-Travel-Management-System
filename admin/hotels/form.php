<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_admin();
$pdo = db();
$id = (int) get('id');
$rec = null;
if ($id > 0) {
    $s = $pdo->prepare('SELECT * FROM hotels WHERE hotel_id = ?');
    $s->execute([$id]);
    $rec = $s->fetch();
    if (!$rec) { flash('danger', 'الفندق غير موجود.'); redirect('admin/hotels/index.php'); }
}
$errors = [];
$v = $rec ?: ['name' => '', 'location' => '', 'city' => 'madinah', 'stars' => 3, 'contact_phone' => ''];

if (is_post()) {
    csrf_verify();
    $v = ['name' => post('name'), 'location' => post('location'), 'city' => post('city'), 'stars' => (int) post('stars'), 'contact_phone' => post('contact_phone')];
    if (strlen_u($v['name']) < 3 || strlen_u($v['name']) > 120) $errors['name'] = 'اسم الفندق من 3 إلى 120 حرفاً.';
    if (strlen_u($v['location']) < 3 || strlen_u($v['location']) > 150) $errors['location'] = 'أدخل الموقع.';
    if (!isset(labels('city')[$v['city']])) $errors['city'] = 'اختر المدينة.';
    if ($v['stars'] < 1 || $v['stars'] > 5) $errors['stars'] = 'عدد النجوم من 1 إلى 5.';
    if ($v['contact_phone'] !== '' && !valid_phone($v['contact_phone'])) $errors['contact_phone'] = 'رقم غير صالح.';
    if (!$errors) {
        $ph = $v['contact_phone'] !== '' ? $v['contact_phone'] : null;
        if ($rec) {
            $pdo->prepare('UPDATE hotels SET name=?, location=?, city=?, stars=?, contact_phone=? WHERE hotel_id=?')->execute([$v['name'], $v['location'], $v['city'], $v['stars'], $ph, $id]);
            flash('success', 'تم تحديث الفندق.');
        } else {
            $pdo->prepare('INSERT INTO hotels (name, location, city, stars, contact_phone) VALUES (?,?,?,?,?)')->execute([$v['name'], $v['location'], $v['city'], $v['stars'], $ph]);
            $id = (int) $pdo->lastInsertId();
            flash('success', 'تمت إضافة الفندق. يمكنك الآن إضافة غرفه.');
            redirect('admin/hotels/rooms.php?hotel_id=' . $id);
        }
        redirect('admin/hotels/index.php');
    }
}
$pageTitle = $rec ? 'تعديل فندق' : 'إضافة فندق';
$area = 'admin';
$navActive = 'hotels';
require ROOT_PATH . '/includes/header.php';
?>
<div class="card" style="max-width:760px"><div class="card-body">
<form method="post" class="needs-validation" novalidate><?= csrf_field() ?>
  <div class="row g-3">
    <div class="col-md-8"><label class="form-label req" for="name">اسم الفندق</label><input class="form-control" id="name" name="name" required maxlength="120" value="<?= e($v['name']) ?>"><?= err($errors, 'name') ?></div>
    <div class="col-md-4"><label class="form-label req" for="city">المدينة</label><select class="form-select" id="city" name="city" required><?= options('city', $v['city']) ?></select><?= err($errors, 'city') ?></div>
    <div class="col-md-8"><label class="form-label req" for="location">الموقع / العنوان</label><input class="form-control" id="location" name="location" required maxlength="150" value="<?= e($v['location']) ?>"><?= err($errors, 'location') ?></div>
    <div class="col-md-2"><label class="form-label req" for="stars">النجوم</label><input class="form-control" type="number" id="stars" name="stars" min="1" max="5" required value="<?= (int) $v['stars'] ?>"><?= err($errors, 'stars') ?></div>
    <div class="col-md-6"><label class="form-label" for="contact_phone">هاتف الفندق</label><input class="form-control" id="contact_phone" name="contact_phone" dir="ltr" value="<?= e($v['contact_phone'] ?? '') ?>"><?= err($errors, 'contact_phone') ?></div>
  </div>
  <div class="mt-4 d-flex gap-2"><button class="btn btn-primary">حفظ</button><a class="btn btn-light" href="index.php">إلغاء</a></div>
</form></div></div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
