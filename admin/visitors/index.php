<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_staff();
$pdo = db();

if (is_post()) {
    csrf_verify();
    require_admin();                                   // deletion is admin-only
    $id = (int) post('user_id');
    try {
        $pdo->prepare('DELETE FROM users WHERE user_id = ?')->execute([$id]);
        flash('success', 'تم حذف الزائر.');
    } catch (PDOException $ex) {
        flash('danger', 'لا يمكن حذف زائر لديه حجوزات. قم بإلغاء/حذف حجوزاته أولاً.');
    }
    redirect('admin/visitors/index.php');
}

$q = get('q');
$sql = 'SELECT u.*, (SELECT COUNT(*) FROM bookings b WHERE b.user_id = u.user_id) AS bookings_count FROM users u';
$args = [];
if ($q !== '') {
    $sql .= ' WHERE u.name LIKE ? OR u.phone LIKE ? OR u.group_number LIKE ? OR u.nationality LIKE ?';
    $like = '%' . $q . '%';
    $args = [$like, $like, $like, $like];
}
$sql .= ' ORDER BY u.created_at DESC, u.user_id DESC LIMIT 500';
$st = $pdo->prepare($sql);
$st->execute($args);
$rows = $st->fetchAll();

$pageTitle = 'إدارة الزوار';
$area = 'admin';
$navActive = 'visitors';
require ROOT_PATH . '/includes/header.php';
?>
<div class="filter-bar d-flex flex-wrap gap-2 mb-3">
  <form class="d-flex gap-2 flex-grow-1" method="get"><input class="form-control" name="q" placeholder="بحث بالاسم أو الجوال أو الجنسية أو رقم المجموعة" value="<?= e($q) ?>"><button class="btn btn-primary">بحث</button><?php if ($q !== ''): ?><a class="btn btn-light" href="index.php">مسح</a><?php endif; ?></form>
  <a class="btn btn-teal" href="form.php"><i class="bi bi-plus-lg"></i> إضافة زائر</a>
</div>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
  <thead><tr><th>#</th><th>الاسم</th><th>الجنسية</th><th>الجوال</th><th>المجموعة</th><th>الحجوزات</th><th>التسجيل</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $u): ?>
    <tr><td><?= (int) $u['user_id'] ?></td><td><a href="view.php?id=<?= (int) $u['user_id'] ?>"><?= e($u['name']) ?></a></td><td><?= e($u['nationality']) ?></td><td dir="ltr" class="text-end"><?= e($u['phone']) ?></td><td><?= e($u['group_number'] ?? '—') ?></td><td><?= (int) $u['bookings_count'] ?></td><td><?= e(fmt_date($u['created_at'])) ?></td>
      <td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="form.php?id=<?= (int) $u['user_id'] ?>">تعديل</a>
      <?php if (is_admin()): ?><form method="post" class="d-inline" data-confirm="حذف الزائر نهائياً؟"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>"><button class="btn btn-sm btn-outline-danger">حذف</button></form><?php endif; ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="8" class="empty">لا توجد نتائج.</td></tr><?php endif; ?>
  </tbody></table></div></div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
