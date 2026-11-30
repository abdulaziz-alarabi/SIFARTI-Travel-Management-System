<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_admin();
$pdo = db();
$me = current_user()['id'];

if (is_post()) {
    csrf_verify();
    $id = (int) post('employee_id');
    if ($id === $me) {
        flash('danger', 'لا يمكنك تعطيل أو حذف حسابك الحالي.');
    } elseif (post('action') === 'toggle') {
        $pdo->prepare('UPDATE employees SET is_active = 1 - is_active WHERE employee_id = ?')->execute([$id]);
        flash('success', 'تم تغيير حالة الحساب.');
    }
    redirect('admin/employees/index.php');
}
$rows = $pdo->query('SELECT * FROM employees ORDER BY role, name')->fetchAll();
$pageTitle = 'إدارة الموظفين';
$area = 'admin';
$navActive = 'employees';
require ROOT_PATH . '/includes/header.php';
?>
<div class="d-flex mb-3"><a class="btn btn-teal ms-auto" href="form.php"><i class="bi bi-plus-lg"></i> إضافة موظف</a></div>
<div class="card"><div class="table-responsive"><table class="table mb-0">
  <thead><tr><th>#</th><th>الاسم</th><th>الجوال</th><th>الدور</th><th>الحالة</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= (int) $r['employee_id'] ?></td><td><?= e($r['name']) ?></td><td dir="ltr" class="text-end"><?= e($r['phone']) ?></td><td><?= e(lbl('role', $r['role'])) ?></td>
      <td><?= $r['is_active'] ? '<span class="badge bg-success-subtle text-success-emphasis">فعّال</span>' : '<span class="badge bg-secondary-subtle text-secondary-emphasis">معطّل</span>' ?></td>
      <td class="text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="form.php?id=<?= (int) $r['employee_id'] ?>">تعديل</a>
        <?php if ((int) $r['employee_id'] !== $me): ?><form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="employee_id" value="<?= (int) $r['employee_id'] ?>"><button class="btn btn-sm btn-outline-warning"><?= $r['is_active'] ? 'تعطيل' : 'تفعيل' ?></button></form><?php endif; ?></td></tr>
  <?php endforeach; ?></tbody></table></div></div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
