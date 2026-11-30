<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_staff();
$pdo = db();
$id = (int) get('id');
$rec = null;
if ($id > 0) {
    $s = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
    $s->execute([$id]);
    $rec = $s->fetch();
    if (!$rec) { flash('danger', 'الزائر غير موجود.'); redirect('admin/visitors/index.php'); }
}
$errors = [];
$v = $rec ? ['name' => $rec['name'], 'nationality' => $rec['nationality'], 'phone' => $rec['phone'], 'group_number' => (string) $rec['group_number']]
          : ['name' => '', 'nationality' => '', 'phone' => '', 'group_number' => ''];

if (is_post()) {
    csrf_verify();
    foreach ($v as $k => $_) { $v[$k] = post($k); }
    $pass = $_POST['password'] ?? '';
    if (!is_string($pass)) $pass = '';
    if (strlen_u($v['name']) < 3 || strlen_u($v['name']) > 100) $errors['name'] = 'الاسم من 3 إلى 100 حرف.';
    if ($v['nationality'] === '' || strlen_u($v['nationality']) > 60) $errors['nationality'] = 'أدخل الجنسية.';
    if (!valid_phone($v['phone'])) $errors['phone'] = 'رقم الجوال غير صالح.';
    if (strlen_u($v['group_number']) > 30) $errors['group_number'] = 'رقم المجموعة طويل جداً.';
    if (!$rec && strlen($pass) < 8) $errors['password'] = 'كلمة المرور 8 أحرف على الأقل.';
    if ($rec && $pass !== '' && strlen($pass) < 8) $errors['password'] = 'كلمة المرور 8 أحرف على الأقل.';
    if (!$errors) {
        $c = $pdo->prepare('SELECT 1 FROM users WHERE phone = ? AND user_id <> ?');
        $c->execute([$v['phone'], $id]);
        if ($c->fetchColumn()) $errors['phone'] = 'رقم الجوال مسجّل مسبقاً.';
    }
    if (!$errors) {
        $grp = $v['group_number'] !== '' ? $v['group_number'] : null;
        if ($rec) {
            $pdo->prepare('UPDATE users SET name=?, nationality=?, phone=?, group_number=? WHERE user_id=?')->execute([$v['name'], $v['nationality'], $v['phone'], $grp, $id]);
            if ($pass !== '') $pdo->prepare('UPDATE users SET password=? WHERE user_id=?')->execute([password_hash($pass, PASSWORD_DEFAULT), $id]);
            flash('success', 'تم تحديث بيانات الزائر.');
        } else {
            $pdo->prepare('INSERT INTO users (name, nationality, phone, group_number, password) VALUES (?,?,?,?,?)')->execute([$v['name'], $v['nationality'], $v['phone'], $grp, password_hash($pass, PASSWORD_DEFAULT)]);
            flash('success', 'تمت إضافة الزائر.');
        }
        redirect('admin/visitors/index.php');
    }
}
$pageTitle = $rec ? 'تعديل زائر' : 'إضافة زائر';
$area = 'admin';
$navActive = 'visitors';
require ROOT_PATH . '/includes/header.php';
?>
<div class="card" style="max-width:760px"><div class="card-body">
<form method="post" class="needs-validation" novalidate><?= csrf_field() ?>
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label req" for="name">الاسم</label><input class="form-control" id="name" name="name" required maxlength="100" value="<?= e($v['name']) ?>"><?= err($errors, 'name') ?></div>
    <div class="col-md-6"><label class="form-label req" for="nationality">الجنسية</label><input class="form-control" id="nationality" name="nationality" list="nats" required value="<?= e($v['nationality']) ?>"><datalist id="nats"><?php foreach (nationalities() as $n): ?><option value="<?= e($n) ?>"><?php endforeach; ?></datalist><?= err($errors, 'nationality') ?></div>
    <div class="col-md-6"><label class="form-label req" for="phone">الجوال</label><input class="form-control" id="phone" name="phone" dir="ltr" required value="<?= e($v['phone']) ?>"><?= err($errors, 'phone') ?></div>
    <div class="col-md-6"><label class="form-label" for="group_number">رقم المجموعة</label><input class="form-control" id="group_number" name="group_number" maxlength="30" value="<?= e($v['group_number']) ?>"><?= err($errors, 'group_number') ?></div>
    <div class="col-md-6"><label class="form-label <?= $rec ? '' : 'req' ?>" for="password">كلمة المرور <?= $rec ? '(اتركها فارغة دون تغيير)' : '' ?></label><input class="form-control" type="password" id="password" name="password" autocomplete="new-password" <?= $rec ? '' : 'required' ?>><?= err($errors, 'password') ?></div>
  </div>
  <div class="mt-4 d-flex gap-2"><button class="btn btn-primary">حفظ</button><a class="btn btn-light" href="index.php">إلغاء</a></div>
</form></div></div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
