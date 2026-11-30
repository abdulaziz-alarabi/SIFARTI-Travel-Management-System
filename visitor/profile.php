<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_visitor();

$uid = current_user()['id'];
$pdo = db();
$s = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
$s->execute([$uid]);
$me = $s->fetch();
$errors = [];
$v = ['name' => $me['name'], 'nationality' => $me['nationality'], 'phone' => $me['phone'], 'group_number' => (string) $me['group_number']];

if (is_post()) {
    csrf_verify();
    foreach ($v as $k => $_) { $v[$k] = post($k); }
    $cur = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';

    if (strlen_u($v['name']) < 3 || strlen_u($v['name']) > 100) $errors['name'] = 'الاسم من 3 إلى 100 حرف.';
    if ($v['nationality'] === '' || strlen_u($v['nationality']) > 60) $errors['nationality'] = 'أدخل الجنسية.';
    if (!valid_phone($v['phone'])) $errors['phone'] = 'رقم الجوال غير صالح.';
    if (strlen_u($v['group_number']) > 30) $errors['group_number'] = 'رقم المجموعة طويل جداً.';
    if (!$errors) {
        $c = $pdo->prepare('SELECT 1 FROM users WHERE phone = ? AND user_id <> ?');
        $c->execute([$v['phone'], $uid]);
        if ($c->fetchColumn()) $errors['phone'] = 'رقم الجوال مستخدم من حساب آخر.';
    }
    $newHash = null;
    if (is_string($new) && $new !== '') {
        if (!is_string($cur) || !password_verify($cur, $me['password'])) $errors['current_password'] = 'كلمة المرور الحالية غير صحيحة.';
        elseif (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/[0-9]/', $new)) $errors['new_password'] = 'كلمة المرور الجديدة 8 أحرف على الأقل (حروف وأرقام).';
        else $newHash = password_hash($new, PASSWORD_DEFAULT);
    }
    if (!$errors) {
        $pdo->prepare('UPDATE users SET name=?, nationality=?, phone=?, group_number=? WHERE user_id=?')
            ->execute([$v['name'], $v['nationality'], $v['phone'], $v['group_number'] !== '' ? $v['group_number'] : null, $uid]);
        if ($newHash) $pdo->prepare('UPDATE users SET password=? WHERE user_id=?')->execute([$newHash, $uid]);
        $_SESSION['auth']['name'] = $v['name'];
        flash('success', 'تم حفظ بياناتك.');
        redirect('visitor/profile.php');
    }
}

$pageTitle = 'ملفي الشخصي';
$area = 'visitor';
$navActive = 'profile.php';
require ROOT_PATH . '/includes/header.php';
?>
<h1 class="h4 mb-3">ملفي الشخصي</h1>
<div class="card" style="max-width:720px"><div class="card-body">
<form method="post" class="needs-validation" novalidate><?= csrf_field() ?>
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label req" for="name">الاسم</label><input class="form-control" id="name" name="name" required maxlength="100" value="<?= e($v['name']) ?>"><?= err($errors, 'name') ?></div>
    <div class="col-md-6"><label class="form-label req" for="nationality">الجنسية</label><input class="form-control" id="nationality" name="nationality" list="nats" required value="<?= e($v['nationality']) ?>"><datalist id="nats"><?php foreach (nationalities() as $n): ?><option value="<?= e($n) ?>"><?php endforeach; ?></datalist><?= err($errors, 'nationality') ?></div>
    <div class="col-md-6"><label class="form-label req" for="phone">الجوال</label><input class="form-control" id="phone" name="phone" dir="ltr" required value="<?= e($v['phone']) ?>"><?= err($errors, 'phone') ?></div>
    <div class="col-md-6"><label class="form-label" for="group_number">رقم المجموعة</label><input class="form-control" id="group_number" name="group_number" maxlength="30" value="<?= e($v['group_number']) ?>"><?= err($errors, 'group_number') ?></div>
  </div>
  <hr><h2 class="h6">تغيير كلمة المرور (اختياري)</h2>
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label" for="current_password">الحالية</label><input class="form-control" type="password" id="current_password" name="current_password" autocomplete="current-password"><?= err($errors, 'current_password') ?></div>
    <div class="col-md-6"><label class="form-label" for="new_password">الجديدة</label><input class="form-control" type="password" id="new_password" name="new_password" autocomplete="new-password"><?= err($errors, 'new_password') ?></div>
  </div>
  <button class="btn btn-primary mt-4">حفظ</button>
</form></div></div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
