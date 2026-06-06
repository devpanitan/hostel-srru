<?php
require_once __DIR__ . '/../includes/layout.php';
require_role(['Staff', 'Admin']);

$pdo = db();
$newR    = (int)$pdo->query("SELECT COUNT(*) FROM repairs WHERE status='แจ้งใหม่'")->fetchColumn();
$inProg  = (int)$pdo->query("SELECT COUNT(*) FROM repairs WHERE status='กำลังดำเนินการ'")->fetchColumn();

render_header('แดชบอร์ดเจ้าหน้าที่');
?>
<h4 class="mb-3">แดชบอร์ดเจ้าหน้าที่หอพัก</h4>
<div class="row g-3">
  <div class="col-md-6"><div class="card menu-card h-100"><div class="card-body">
    <div class="d-flex justify-content-between align-items-start">
      <div class="ic"><i class="bi bi-tools"></i></div>
      <div class="text-end"><span class="h4 fw-bold text-danger"><?= $newR ?></span>
        <div class="small text-muted">แจ้งใหม่ · กำลังทำ <?= $inProg ?></div></div>
    </div>
    <h6 class="text-muted mt-2 mb-1">รายการแจ้งซ่อม (รับเรื่อง/อัปเดตสถานะ)</h6>
    <a href="<?= base_url('staff/repairs.php') ?>" class="stretched-link small">จัดการแจ้งซ่อม →</a>
  </div></div></div>
  <div class="col-md-6"><div class="card menu-card h-100"><div class="card-body">
    <div class="ic"><i class="bi bi-bar-chart"></i></div>
    <h6 class="text-muted mt-2 mb-1">ข้อมูลห้องพัก / ผู้เข้าพัก (อ่านอย่างเดียว)</h6>
    <a href="<?= base_url('admin/reports.php') ?>" class="stretched-link small">ดูรายงาน →</a>
  </div></div></div>
</div>
<p class="text-muted mt-4 small">* สิทธิ์: ดูข้อมูลได้ทั้งหมด แก้ไขได้เฉพาะสถานะแจ้งซ่อม</p>
<?php
render_footer();
