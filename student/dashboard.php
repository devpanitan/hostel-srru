<?php
require_once __DIR__ . '/../includes/layout.php';
require_role(['Student']);

$sid = (int)current_user()['id'];
$pdo = db();

$st = $pdo->prepare("SELECT status FROM bookings WHERE student_id=? ORDER BY booking_id DESC LIMIT 1");
$st->execute([$sid]); $bkStatus = $st->fetchColumn() ?: 'ยังไม่จอง';

$st = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE student_id=? AND payment_status='ค้างชำระ'");
$st->execute([$sid]); $due = (float)$st->fetchColumn();

$st = $pdo->prepare("SELECT COUNT(*) FROM repairs WHERE student_id=? AND status<>'เสร็จสิ้น'");
$st->execute([$sid]); $openR = (int)$st->fetchColumn();

render_header('หน้าหลักนักศึกษา');
?>
<h4 class="mb-3">ยินดีต้อนรับ, <?= htmlspecialchars(current_user()['name']) ?></h4>
<div class="row g-3">
  <div class="col-sm-6 col-lg-4"><div class="card menu-card h-100"><div class="card-body">
    <div class="ic"><i class="bi bi-building-add"></i></div>
    <h6 class="text-muted mt-2 mb-1">จองหอพัก</h6>
    <a href="<?= base_url('student/book.php') ?>" class="stretched-link small">จองหอ →</a>
  </div></div></div>
  <div class="col-sm-6 col-lg-4"><div class="card menu-card h-100"><div class="card-body">
    <div class="d-flex justify-content-between align-items-start">
      <div class="ic"><i class="bi bi-hourglass-split"></i></div>
      <span class="badge bg-secondary align-self-center"><?= htmlspecialchars($bkStatus) ?></span>
    </div>
    <h6 class="text-muted mt-2 mb-1">สถานะการจอง</h6>
    <a href="<?= base_url('student/status.php') ?>" class="stretched-link small">ตรวจสอบสถานะ →</a>
  </div></div></div>
  <div class="col-sm-6 col-lg-4"><div class="card menu-card h-100"><div class="card-body">
    <div class="d-flex justify-content-between align-items-start">
      <div class="ic"><i class="bi bi-receipt"></i></div>
      <div class="h4 fw-bold mb-0 <?= $due>0?'text-danger':'text-success' ?>"><?= number_format($due) ?></div>
    </div>
    <h6 class="text-muted mt-2 mb-1">ยอดค้างชำระ (บาท)</h6>
    <a href="<?= base_url('student/payments.php') ?>" class="stretched-link small">ดูค่าใช้จ่าย →</a>
  </div></div></div>
  <div class="col-sm-6 col-lg-4"><div class="card menu-card h-100"><div class="card-body">
    <div class="d-flex justify-content-between align-items-start">
      <div class="ic"><i class="bi bi-tools"></i></div>
      <div class="h4 fw-bold mb-0 text-primary"><?= $openR ?></div>
    </div>
    <h6 class="text-muted mt-2 mb-1">แจ้งซ่อมที่ยังไม่เสร็จ</h6>
    <a href="<?= base_url('student/repair.php') ?>" class="stretched-link small">แจ้งซ่อม →</a>
  </div></div></div>
</div>
<?php
render_footer();
