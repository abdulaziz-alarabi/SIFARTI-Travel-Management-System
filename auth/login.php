<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (current_user()) {
    redirect(home_for(current_user()['role']));
}

$error = '';
if (is_post()) {
    csrf_verify();
    $phone = post('phone');
    $pass  = $_POST['password'] ?? '';
    $kind  = post('kind') === 'staff' ? 'staff' : 'visitor';

    if (($_SESSION['login_lock'] ?? 0) > time()) {
        $error = 'محاولات كثيرة. حاول بعد دقيقة.';
    } elseif ($phone === '' || !is_string($pass) || $pass === '') {
        $error = 'أدخل رقم الجوال وكلمة المرور.';
    } else {
        $pdo = db();
        if ($kind === 'staff') {
            $st = $pdo->prepare('SELECT employee_id AS id, name, role, password FROM employees WHERE phone = ? AND is_active = 1');
        } else {
            $st = $pdo->prepare('SELECT user_id AS id, name, \'visitor\' AS role, password FROM users WHERE phone = ?');
        }
        $st->execute([$phone]);
        $row = $st->fetch();
        if ($row && password_verify($pass, $row['password'])) {
            login_session($row['role'], (int) $row['id'], $row['name']);
            flash('success', 'مرحباً ' . $row['name']);
            redirect(home_for($row['role']));
        }
        $_SESSION['login_fail'] = ($_SESSION['login_fail'] ?? 0) + 1;
        if ($_SESSION['login_fail'] >= 5) {
            $_SESSION['login_lock'] = time() + 60;
            $_SESSION['login_fail'] = 0;
        }
        $error = 'رقم الجوال أو كلمة المرور غير صحيحة.';
    }
}

$pageTitle = 'تسجيل الدخول';
$area = 'auth';
require ROOT_PATH . '/includes/header.php';
?>
<div class="auth-brand"><i class="bi bi-airplane-engines"></i><h1>سفرتي</h1><p>نظام إدارة خدمات الحج والعمرة والزوار — المدينة المنورة</p></div>
<div class="card auth-card">
  <h2 class="h5 mb-3">تسجيل الدخول</h2>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
  <form method="post" class="needs-validation" novalidate>
    <?= csrf_field() ?>
    <div class="btn-group w-100 mb-3" role="group" aria-label="نوع الحساب">
      <input type="radio" class="btn-check" name="kind" id="k1" value="visitor" <?= post('kind') !== 'staff' ? 'checked' : '' ?>>
      <label class="btn btn-outline-primary" for="k1">زائر / مستفيد</label>
      <input type="radio" class="btn-check" name="kind" id="k2" value="staff" <?= post('kind') === 'staff' ? 'checked' : '' ?>>
      <label class="btn btn-outline-primary" for="k2">موظف / مدير</label>
    </div>
    <div class="mb-3"><label class="form-label req" for="phone">رقم الجوال</label>
      <input class="form-control" id="phone" name="phone" inputmode="tel" dir="ltr" required value="<?= e(post('phone')) ?>"></div>
    <div class="mb-3"><label class="form-label req" for="password">كلمة المرور</label>
      <input class="form-control" type="password" id="password" name="password" required></div>
    <button class="btn btn-primary w-100">دخول</button>
  </form>
  <div class="text-center mt-3 small">ليس لديك حساب؟ <a href="<?= e(url('auth/register.php')) ?>">سجّل كزائر</a></div>
  <?php if (cfg('demo_hints')): ?>
  <div class="demo-box mt-3" dir="rtl"><strong>حسابات تجريبية</strong> (كلمة المرور: <code>Demo@1234</code>)<br>
    مدير: 0500000001 · موظف: 0500000002 · زائر: 0555000001</div>
  <?php endif; ?>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
