<?php
// includes/layout.php — เลย์เอาต์ธีม University Clean (sidebar + topbar)
require_once __DIR__ . '/auth.php';

// เมนูตามบทบาท: [path, label, bootstrap-icon]
function menu_for(string $role): array
{
    if ($role === 'Admin') {
        return [
            ['admin/dashboard.php', 'แดชบอร์ด', 'bi-grid-1x2'],
            ['admin/bookings.php',  'จัดการการจอง', 'bi-clipboard-check'],
            ['admin/rooms.php',     'จัดการห้อง/หอ', 'bi-door-open'],
            ['admin/payments.php',  'ค่าใช้จ่าย', 'bi-cash-coin'],
            ['staff/repairs.php',   'แจ้งซ่อม', 'bi-tools'],
            ['admin/reports.php',   'รายงานสรุป', 'bi-bar-chart'],
        ];
    }
    if ($role === 'Staff') {
        return [
            ['staff/dashboard.php', 'แดชบอร์ด', 'bi-grid-1x2'],
            ['staff/repairs.php',   'แจ้งซ่อม', 'bi-tools'],
            ['admin/reports.php',   'รายงานสรุป', 'bi-bar-chart'],
        ];
    }
    return [ // Student
        ['student/dashboard.php', 'หน้าหลัก', 'bi-house'],
        ['student/book.php',      'จองหอพัก', 'bi-building-add'],
        ['student/status.php',    'สถานะการจอง', 'bi-hourglass-split'],
        ['student/payments.php',  'ค่าใช้จ่ายของฉัน', 'bi-receipt'],
        ['student/repair.php',    'แจ้งซ่อม', 'bi-tools'],
    ];
}

function render_header(string $title): void
{
    $u = current_user();
    $roleLabel = ['Admin' => 'ผู้ดูแลระบบ', 'Staff' => 'เจ้าหน้าที่', 'Student' => 'นักศึกษา'][$u['role']] ?? '';
    $menu = menu_for($u['role']);
    $current = $_SERVER['SCRIPT_NAME'] ?? '';
    ?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($title) ?> | หอพัก SRRU</title>
  <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= base_url('assets/theme.css') ?>" rel="stylesheet">
</head>
<body>
<div class="app-shell d-flex">

  <!-- Sidebar (offcanvas บนจอเล็ก, ติดอยู่บนจอใหญ่) -->
  <div class="offcanvas-md offcanvas-start app-sidebar" tabindex="-1" id="sidebar">
    <div class="brand d-flex justify-content-between align-items-start">
      <div>
        <b class="d-block">หอพักนักศึกษา</b>
        <small>ม.ราชภัฏสุรินทร์</small>
      </div>
      <button class="btn-close btn-close-white d-md-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar"></button>
    </div>
    <nav class="app-nav">
      <?php foreach ($menu as [$path, $label, $icon]): ?>
        <?php $active = str_ends_with($current, $path) ? 'active' : ''; ?>
        <a class="<?= $active ?>" href="<?= base_url($path) ?>"><i class="bi <?= $icon ?>"></i><?= $label ?></a>
      <?php endforeach; ?>
      <a href="<?= base_url('logout.php') ?>"><i class="bi bi-box-arrow-right"></i>ออกจากระบบ</a>
    </nav>
  </div>

  <!-- Main column -->
  <div class="flex-fill" style="min-width:0;">
    <div class="app-topbar">
      <button class="btn btn-sm btn-light d-md-none" data-bs-toggle="offcanvas" data-bs-target="#sidebar"><i class="bi bi-list"></i></button>
      <div class="who ms-auto">
        <i class="bi bi-person-circle"></i> <?= htmlspecialchars($u['name']) ?>
        <span class="role-pill"><?= $roleLabel ?></span>
      </div>
    </div>
    <main class="app-main">
    <?php
}

function render_footer(): void
{
    ?>
    </main>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
    <?php
}
