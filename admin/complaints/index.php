<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_staff();
$pdo = db();

$q = get('q'); $status = get('status'); $type = get('type');
$where = []; $args = [];
if ($q !== '') { $where[] = '(u.name LIKE ? OR c.notes LIKE ? OR c.complaint_id = ?)'; $args[] = "%$q%"; $args[] = "%$q%"; $args[] = (int) $q; }
if (isset(labels('complaint_status')[$status])) { $where[] = 'c.status = ?'; $args[] = $status; }
if (isset(labels('complaint_type')[$type])) { $where[] = 'c.complaint_type = ?'; $args[] = $type; }
$st = $pdo->prepare('SELECT c.*, u.name AS visitor_name FROM complaints c JOIN users u ON u.user_id = c.user_id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY FIELD(c.status,\'new\',\'in_review\',\'resolved\',\'rejected\'), c.created_at DESC LIMIT 500');
$st->execute($args);
$rows = $st->fetchAll();
$counts = $pdo->query('SELECT status, COUNT(*) FROM complaints GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);

$pageTitle = 'إدارة الشكاوى';
$area = 'admin';
$navActive = 'complaints';
require ROOT_PATH . '/includes/header.php';
?>
<div class="d-flex flex-wrap gap-3 mb-3">
  <?php foreach (labels('complaint_status') as $k => $t): ?><span class="stat" style="padding:.6rem 1rem"><span><?= badge('complaint_status', $k) ?></span> <strong class="fs-5"><?= (int) ($counts[$k] ?? 0) ?></strong></span><?php endforeach; ?>
</div>
<form class="filter-bar row g-2 mb-3" method="get">
  <div class="col-md-4"><input class="form-control" name="q" placeholder="بحث باسم الزائر أو نص الشكوى" value="<?= e($q) ?>"></div>
  <div class="col-md-3"><select class="form-select" name="status"><?= options('complaint_status', $status, true, 'كل الحالات') ?></select></div>
  <div class="col-md-3"><select class="form-select" name="type"><?= options('complaint_type', $type, true, 'كل الأنواع') ?></select></div>
  <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary">تصفية</button><a class="btn btn-light" href="index.php">مسح</a></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
  <thead><tr><th>#</th><th>الزائر</th><th>النوع</th><th>الشكوى</th><th>الحالة</th><th>التاريخ</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $c): ?>
    <tr><td><?= (int) $c['complaint_id'] ?></td><td><?= e($c['visitor_name']) ?></td><td><?= e(lbl('complaint_type', $c['complaint_type'])) ?></td>
      <td style="max-width:340px"><?= e(mb_strimwidth($c['notes'], 0, 90, '…', 'UTF-8')) ?></td><td><?= badge('complaint_status', $c['status']) ?></td><td><?= e(fmt_date($c['created_at'])) ?></td>
      <td><a class="btn btn-sm btn-outline-primary" href="view.php?id=<?= (int) $c['complaint_id'] ?>">مراجعة</a></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="empty">لا توجد شكاوى.</td></tr><?php endif; ?>
  </tbody></table></div></div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
