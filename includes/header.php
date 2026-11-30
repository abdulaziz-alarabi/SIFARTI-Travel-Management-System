<?php
/** Expects: $pageTitle (string), $area ('admin'|'visitor'|'auth'), optional $navActive. */
$pageTitle = $pageTitle ?? 'سفارتي';
$area      = $area ?? 'visitor';
$navActive = $navActive ?? '';
$authUser  = current_user();
?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | سفارتي</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="area-<?= e($area) ?>">
<?php if ($area === 'admin'): ?>
  <?php require ROOT_PATH . '/includes/sidebar.php'; ?>
  <div class="admin-main">
    <header class="topbar">
      <button class="btn btn-light d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-label="القائمة"><i class="bi bi-list"></i></button>
      <h1 class="topbar-title"><?= e($pageTitle) ?></h1>
      <div class="ms-auto d-flex align-items-center gap-3">
        <span class="small text-muted d-none d-sm-inline"><i class="bi bi-person-circle"></i> <?= e($authUser['name'] ?? '') ?> (<?= e(lbl('role', $authUser['role'] ?? '')) ?>)</span>
        <form method="post" action="<?= e(url('auth/logout.php')) ?>" class="m-0"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary"><i class="bi bi-box-arrow-left"></i> خروج</button></form>
      </div>
    </header>
    <main class="admin-content">
<?php elseif ($area === 'visitor'): ?>
  <nav class="navbar navbar-expand-md visitor-nav">
    <div class="container">
      <a class="navbar-brand brand" href="<?= e(url('visitor/dashboard.php')) ?>"><i class="bi bi-airplane-engines"></i> سفارتي</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#vnav" aria-label="القائمة"><span class="navbar-toggler-icon"></span></button>
      <div class="collapse navbar-collapse" id="vnav">
        <ul class="navbar-nav me-3 gap-md-1">
          <?php foreach ([['dashboard.php', 'الرئيسية'], ['booking_new.php', 'حجز جديد'], ['bookings.php', 'حجوزاتي'], ['complaints.php', 'الشكاوى'], ['profile.php', 'ملفي الشخصي']] as [$f, $t]): ?>
            <li class="nav-item"><a class="nav-link<?= $navActive === $f ? ' active' : '' ?>" href="<?= e(url('visitor/' . $f)) ?>"><?= e($t) ?></a></li>
          <?php endforeach; ?>
        </ul>
        <form method="post" action="<?= e(url('auth/logout.php')) ?>" class="ms-auto m-0 d-flex align-items-center gap-2">
          <span class="small text-muted"><?= e($authUser['name'] ?? '') ?></span><?= csrf_field() ?>
          <button class="btn btn-sm btn-outline-secondary">خروج</button>
        </form>
      </div>
    </div>
  </nav>
  <main class="container py-4">
<?php else: ?>
  <main class="auth-wrap">
<?php endif; ?>
<?php foreach (take_flashes() as $f): ?>
  <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show" role="alert">
    <?= e($f['msg']) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="إغلاق"></button>
  </div>
<?php endforeach; ?>
