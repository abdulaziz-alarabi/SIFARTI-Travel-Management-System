<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_admin();
$pdo = db();
$id = (int) get('id');
$rec = null;
if ($id > 0) {
    $s = $pdo->prepare('SELECT * FROM employees WHERE employee_id = ?');
    $s->execute([$id]);
    $rec = $s->fetch();
    if (!$rec) { flash('danger', 'الموظف غير موجود.'); redirect('admin/employees/index.php'); }
}
$errors = [];
$v = $rec ? ['name' => $rec['name'], 'phone' => $rec['phone'], 'role' => $rec['role']] : ['name' => '', 'phone' => '', 'role' => 'employee'];

if (is_post()) {
    csrf_verify();
    $v = ['name' => post('name'), 'phone' => post('phone'), 'role' => post('role')];
    $pass = $_POST['password'] ?? '';
    if (!is_string($pass)) $pass = '';
    if (strlen_u($v['name']) < 3 || strlen_u($v['name']) > 100) $errors['name'] = 'الاسم من 3 إلى 100 حرف.';
    if (!valid_phone($v['phone'])) $errors['phone'] = 'رقم الجوال غير صالح.';
    if (!isset(labels('role')[$v['role']])) $errors['role'] = 'دور غير صالح.';
    if ($rec && (int) $rec['employee_id'] === current_user()['id'] && $v['role'] !== 'admin') $errors['role'] = 'لا يمكنك تخفيض صلاحيات حسابك.';
    if ((!$rec && strlen($pass) < 8) || ($rec && $pass !== '' && strlen($pass) < 8)) $errors['password'] = 'كلمة المرور 8 أحرف على الأقل.';
    if (!$errors) {
        $c = $pdo->prepare('SELECT 1 FROM employees WHERE phone = ? AND employee_id <> ?');
        $c->execute([$v['phone'], $id]);
        if ($c->fetchColumn()) $errors['phone'] = 'رقم الجوال مستخدم.';
    }
    if (!$errors) {
        if ($rec) {
            $pdo->prepare('UPDATE employees SET name=?, phone=?, role=? WHERE employee_id=?')->execute([$v['name'], $v['phone'], $v['role'], $id]);
            if ($pass !== '') $pdo->prepare('UPDATE employees SET password=? WHERE employee_id=?')->execute([password_hash($pass, PASSWORD_DEFAULT), $id]);
            flash('success', 'تم تحديث الموظف.');
        } else {
            $pdo->prepare('INSERT INTO employees (name, phone, role, password) VALUES (?,?,?,?)')->execute([$v['name'], $v['phone'], $v['role'], password_hash($pass, PASSWORD_DEFAULT)]);
            flash('success', 'تمت إضافة الموظف.');
        }
        redirect('admin/employees/index.php');
    }
}
$pageTitle = $rec ? 'تعديل موظف' : 'إضافة موظف';
$area = 'admin';
$navActive = 'employees';
require ROOT_PATH . '/includes/header.php';
?>
<div class="card" style="max-width:700px"><div class="card-body">
<form method="post" class="needs-validation" novalidate><?= csrf_field() ?>
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label req" for="name">الاسم</label><input class="form-control" id="name" name="name" required maxlength="100" value="<?= e($v['name']) ?>"><?= err($errors, 'name') ?></div>
    <div class="col-md-6"><label class="form-label req" for="phone">الجوال (اسم الدخول)</label><input class="form-control" id="phone" name="phone" dir="ltr" required value="<?= e($v['phone']) ?>"><?= err($errors, 'phone') ?></div>
    <div class="col-md-6"><label class="form-label req" for="role">الدور</label><select class="form-select" id="role" name="role"><?= options('role', $v['role']) ?></select><?= err($errors, 'role') ?></div>
    <div class="col-md-6"><label class="form-label <?= $rec ? '' : 'req' ?>" for="password">كلمة المرور <?= $rec ? '(اتركها فارغة دون تغيير)' : '' ?></label><input class="form-control" type="password" id="password" name="password" autocomplete="new-password" <?= $rec ? '' : 'required' ?>><?= err($errors, 'password') ?></div>
  </div>
  <div class="mt-4 d-flex gap-2"><button class="btn btn-primary">حفظ</button><a class="btn btn-light" href="index.php">إلغاء</a></div>
</form></div></div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
