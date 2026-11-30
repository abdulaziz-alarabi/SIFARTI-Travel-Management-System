<?php
$u = current_user();
$items = [
    ['dashboard',    'admin/dashboard.php',            'bi-speedometer2',   'لوحة التحكم',       ['admin', 'employee']],
    ['visitors',     'admin/visitors/index.php',       'bi-people',         'الزوار',            ['admin', 'employee']],
    ['bookings',     'admin/bookings/index.php',       'bi-journal-check',  'الحجوزات',          ['admin', 'employee']],
    ['hotels',       'admin/hotels/index.php',         'bi-building',       'الفنادق والغرف',    ['admin', 'employee']],
    ['transport',    'admin/transportation/index.php', 'bi-bus-front',      'النقل',             ['admin', 'employee']],
    ['complaints',   'admin/complaints/index.php',     'bi-chat-left-text', 'الشكاوى',           ['admin', 'employee']],
    ['campaigns',    'admin/campaigns/index.php',      'bi-megaphone',      'الحملات',           ['admin', 'employee']],
    ['reports',      'admin/reports/index.php',        'bi-bar-chart-line', 'التقارير',          ['admin', 'employee']],
    ['employees',    'admin/employees/index.php',      'bi-person-badge',   'الموظفون',          ['admin']],
];
?>
<aside class="sidebar offcanvas-lg offcanvas-end" tabindex="-1" id="sidebar">
  <div class="sidebar-brand">
    <i class="bi bi-airplane-engines"></i>
    <div><strong>سفارتي</strong><small>نظام إدارة خدمات الحج والعمرة</small></div>
  </div>
  <nav class="nav flex-column sidebar-nav">
    <?php foreach ($items as [$key, $href, $icon, $text, $roles]): if (!in_array($u['role'] ?? '', $roles, true)) continue; ?>
      <a class="nav-link<?= ($navActive ?? '') === $key ? ' active' : '' ?>" href="<?= e(url($href)) ?>"><i class="bi <?= e($icon) ?>"></i> <?= e($text) ?></a>
    <?php endforeach; ?>
  </nav>
</aside>
