<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_visitor();

$uid = current_user()['id'];
$st = db()->prepare('SELECT COUNT(*) total, COALESCE(SUM(status IN (\'pending\',\'confirmed\',\'in_progress\')),0) active_cnt FROM bookings WHERE user_id = ?');
$st->execute([$uid]);
$stats = $st->fetch();
$oc = db()->prepare('SELECT COUNT(*) FROM complaints WHERE user_id = ? AND status IN (\'new\',\'in_review\')');
$oc->execute([$uid]);
$openComplaints = (int) $oc->fetchColumn();

$latest = db()->prepare('SELECT booking_id, booking_type, start_date, end_date, num_people, status FROM bookings WHERE user_id = ? ORDER BY created_at DESC, booking_id DESC LIMIT 5');
$latest->execute([$uid]);
$latest = $latest->fetchAll();

$pageTitle = 'الرئيسية';
$area = 'visitor';
$navActive = 'dashboard.php';
require ROOT_PATH . '/includes/header.php';
?>
<h1 class="h3 mb-1">مرحباً بك، <?= e(current_user()['name']) ?></h1>
<p class="text-muted mb-4">من هنا يمكنك إدارة حجوزاتك وتقديم الشكاوى ومتابعتها.</p>

<div class="row g-3 mb-4">
  <div class="col-md-4"><a class="action-card" href="<?= e(url('visitor/booking_new.php')) ?>"><div class="ic"><i class="bi bi-plus-circle"></i></div><h2 class="h5">حجز جديد</h2><p class="text-muted small mb-0">أنشئ طلب حجز لعمرة أو حج أو زيارة المدينة.</p></a></div>
  <div class="col-md-4"><a class="action-card teal" href="<?= e(url('visitor/bookings.php')) ?>"><div class="ic"><i class="bi bi-journal-text"></i></div><h2 class="h5">حجوزاتي</h2><p class="text-muted small mb-0">تابع حالة حجوزاتك وتفاصيل الإقامة والنقل.</p></a></div>
  <div class="col-md-4"><a class="action-card amber" href="<?= e(url('visitor/complaints.php')) ?>"><div class="ic"><i class="bi bi-chat-left-text"></i></div><h2 class="h5">تقديم شكوى</h2><p class="text-muted small mb-0">أرسل شكوى أو ملاحظة وتابع الرد عليها.</p></a></div>
</div>

<div class="row g-3 mb-4">
  <div class="col-sm-4"><div class="stat"><div><div class="num"><?= (int) $stats['total'] ?></div><div class="lab">إجمالي حجوزاتي</div></div></div></div>
  <div class="col-sm-4"><div class="stat teal"><div><div class="num"><?= (int) $stats['active_cnt'] ?></div><div class="lab">حجوزات فعّالة</div></div></div></div>
  <div class="col-sm-4"><div class="stat amber"><div><div class="num"><?= $openComplaints ?></div><div class="lab">شكاوى مفتوحة</div></div></div></div>
</div>

<div class="card">
  <div class="card-header">آخر حجوزاتي</div>
  <div class="table-responsive">
    <table class="table mb-0">
      <thead><tr><th>رقم الحجز</th><th>النوع</th><th>من</th><th>إلى</th><th>الأشخاص</th><th>الحالة</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($latest as $b): ?>
        <tr><td>#<?= (int) $b['booking_id'] ?></td><td><?= e(lbl('booking_type', $b['booking_type'])) ?></td><td><?= e(fmt_date($b['start_date'])) ?></td><td><?= e(fmt_date($b['end_date'])) ?></td><td><?= (int) $b['num_people'] ?></td><td><?= badge('booking_status', $b['status']) ?></td>
          <td><a class="btn btn-sm btn-outline-primary" href="<?= e(url('visitor/bookings.php?id=' . (int) $b['booking_id'])) ?>">تفاصيل</a></td></tr>
      <?php endforeach; ?>
      <?php if (!$latest): ?><tr><td colspan="7" class="empty">لا توجد حجوزات بعد. <a href="<?= e(url('visitor/booking_new.php')) ?>">أنشئ حجزك الأول</a></td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
