<?php
require_once __DIR__ . '/../includes/layout.php';
require_role(['Admin']);

$pdo = db();
$pendingBk  = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status='รออนุมัติ'")->fetchColumn();
$availBeds  = (int)$pdo->query("SELECT COALESCE(SUM(capacity-occupied),0) FROM rooms WHERE status<>'ปิดปรับปรุง'")->fetchColumn();
$residents  = (int)$pdo->query("SELECT COUNT(*) FROM stays WHERE stay_status='กำลังพัก'")->fetchColumn();
$unpaid     = (int)$pdo->query("SELECT COUNT(*) FROM payments WHERE payment_status='ค้างชำระ'")->fetchColumn();
$newRepairs = (int)$pdo->query("SELECT COUNT(*) FROM repairs WHERE status='แจ้งใหม่'")->fetchColumn();

$cards = [
  ['admin/bookings.php', 'bi-clipboard-check', $pendingBk,  'คำขอรออนุมัติ',   'จัดการการจอง'],
  ['admin/rooms.php',    'bi-door-open',       $availBeds,  'เตียงว่าง',        'จัดห้อง'],
  ['admin/reports.php',  'bi-people',          $residents,  'เข้าพักปัจจุบัน',  'ดูรายงาน'],
  ['admin/payments.php', 'bi-cash-coin',       $unpaid,     'บิลค้างชำระ',      'จัดการบิล'],
  ['staff/repairs.php',  'bi-tools',           $newRepairs, 'แจ้งซ่อมใหม่',     'จัดการแจ้งซ่อม'],
];

render_header('แดชบอร์ดผู้ดูแลระบบ');
?>
<h4 class="mb-3">แดชบอร์ดผู้ดูแลระบบ</h4>
<div class="row g-3">
  <?php foreach ($cards as [$path, $icon, $num, $label, $cta]): ?>
    <div class="col-sm-6 col-lg-4">
      <div class="card menu-card h-100"><div class="card-body">
        <div class="d-flex justify-content-between align-items-start">
          <div class="ic"><i class="bi <?= $icon ?>"></i></div>
          <div class="display-6 fw-bold text-primary"><?= $num ?></div>
        </div>
        <h6 class="text-muted mt-2 mb-1"><?= $label ?></h6>
        <a href="<?= base_url($path) ?>" class="stretched-link small"><?= $cta ?> →</a>
      </div></div>
    </div>
  <?php endforeach; ?>
</div>
<?php
render_footer();
