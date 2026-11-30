<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (current_user()) {
    redirect(home_for(current_user()['role']));
}

$errors = [];
$in = ['name' => '', 'nationality' => '', 'phone' => '', 'group_number' => ''];

if (is_post()) {
    csrf_verify();
    foreach ($in as $k => $_) { $in[$k] = post($k); }
    $pass = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if (strlen_u($in['name']) < 3 || strlen_u($in['name']) > 100) $errors['name'] = 'الاسم من 3 إلى 100 حرف.';
    if ($in['nationality'] === '' || strlen_u($in['nationality']) > 60) $errors['nationality'] = 'اختر الجنسية.';
    if (!valid_phone($in['phone'])) $errors['phone'] = 'رقم الجوال غير صالح (9–15 رقماً).';
    if ($in['group_number'] !== '' && strlen_u($in['group_number']) > 30) $errors['group_number'] = 'رقم المجموعة طويل جداً.';
    if (!is_string($pass) || strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/[0-9]/', $pass)) {
        $errors['password'] = 'كلمة المرور 8 أحرف على الأقل وتحتوي حروفاً وأرقاماً.';
    } elseif ($pass !== $pass2) {
        $errors['password2'] = 'كلمتا المرور غير متطابقتين.';
    }
    if (!$errors) {
        $chk = db()->prepare('SELECT 1 FROM users WHERE phone = ?');
        $chk->execute([$in['phone']]);
        if ($chk->fetchColumn()) $errors['phone'] = 'رقم الجوال مسجّل مسبقاً.';
    }
    if (!$errors) {
        db()->prepare('INSERT INTO users (name, nationality, phone, group_number, password) VALUES (?,?,?,?,?)')
            ->execute([$in['name'], $in['nationality'], $in['phone'], $in['group_number'] !== '' ? $in['group_number'] : null, password_hash($pass, PASSWORD_DEFAULT)]);
        flash('success', 'تم إنشاء حسابك بنجاح. يمكنك تسجيل الدخول الآن.');
        redirect('auth/login.php');
    }
}

$pageTitle = 'تسجيل زائر جديد';
$area = 'auth';
require ROOT_PATH . '/includes/header.php';
?>
<div class="auth-brand"><i class="bi bi-airplane-engines"></i><h1>سفارتي</h1><p>إنشاء حساب زائر</p></div>
<div class="card auth-card">
  <form method="post" class="needs-validation" novalidate>
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label req" for="name">الاسم الكامل</label>
      <input class="form-control" id="name" name="name" required minlength="3" maxlength="100" value="<?= e($in['name']) ?>"><?= err($errors, 'name') ?></div>
    <div class="mb-3"><label class="form-label req" for="nationality">الجنسية</label>
      <input class="form-control" id="nationality" name="nationality" list="nats" required value="<?= e($in['nationality']) ?>">
      <datalist id="nats"><?php foreach (nationalities() as $n): ?><option value="<?= e($n) ?>"><?php endforeach; ?></datalist><?= err($errors, 'nationality') ?></div>
    <div class="mb-3"><label class="form-label req" for="phone">رقم الجوال</label>
      <input class="form-control" id="phone" name="phone" dir="ltr" inputmode="tel" required pattern="\+?[0-9]{9,15}" value="<?= e($in['phone']) ?>"><?= err($errors, 'phone') ?></div>
    <div class="mb-3"><label class="form-label" for="group_number">رقم المجموعة (اختياري)</label>
      <input class="form-control" id="group_number" name="group_number" maxlength="30" value="<?= e($in['group_number']) ?>"><?= err($errors, 'group_number') ?></div>
    <div class="row g-2 mb-3">
      <div class="col-sm-6"><label class="form-label req" for="password">كلمة المرور</label>
        <input class="form-control" type="password" id="password" name="password" required minlength="8"><?= err($errors, 'password') ?></div>
      <div class="col-sm-6"><label class="form-label req" for="password2">تأكيد كلمة المرور</label>
        <input class="form-control" type="password" id="password2" name="password2" required minlength="8"><?= err($errors, 'password2') ?></div>
    </div>
    <button class="btn btn-primary w-100">إنشاء الحساب</button>
  </form>
  <div class="text-center mt-3 small">لديك حساب؟ <a href="<?= e(url('auth/login.php')) ?>">تسجيل الدخول</a></div>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
