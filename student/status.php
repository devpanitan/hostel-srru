<?php
require_once __DIR__ . '/../includes/layout.php';
require_role(['Student']);

$sid = (int)current_user()['id'];

// คำขอจองทั้งหมดของนักศึกษา + ชื่อหอ
$stmt = db()->prepare("SELECT b.booking_id, b.booked_at, b.status, b.note, d.dorm_name
                       FROM bookings b JOIN dorms d ON d.dorm_id = b.dorm_id
                       WHERE b.student_id = ? ORDER BY b.booking_id DESC");
$stmt->execute([$sid]);
$bookings = $stmt->fetchAll();

// ห้องที่ได้รับ (ถ้าอนุมัติแล้ว)
$stmt = db()->prepare("SELECT r.room_number, d.dorm_name, s.check_in
                       FROM stays s JOIN rooms r ON r.room_id = s.room_id
                       JOIN dorms d ON d.dorm_id = r.dorm_id
                       WHERE s.student_id = ? AND s.stay_status = 'กำลังพัก'
                       ORDER BY s.stay_id DESC LIMIT 1");
$stmt->execute([$sid]);
$stay = $stmt->fetch();

$badge = ['รออนุมัติ' => 'warning text-dark', 'อนุมัติ' => 'success', 'ปฏิเสธ' => 'danger'];

render_header('สถานะการจอง');
?>
<h4 class="mb-3">สถานะการจองของฉัน</h4>

<?php if (isset($_GET['booked'])): ?>
  <div class="alert alert-success">ส่งคำขอจองเรียบร้อย รอผู้ดูแลอนุมัติ</div>
<?php endif; ?>

<?php if ($stay): ?>
  <div class="alert alert-success">
    🎉 คุณได้ห้องพักแล้ว: <strong><?= htmlspecialchars($stay['dorm_name']) ?> ห้อง <?= htmlspecialchars($stay['room_number']) ?></strong>
    <?= $stay['check_in'] ? ' · เข้าพัก ' . htmlspecialchars($stay['check_in']) : '' ?>
  </div>
<?php endif; ?>

<?php if (!$bookings): ?>
  <p>ยังไม่มีคำขอจอง — <a href="<?= base_url('student/book.php') ?>">จองหอพักที่นี่</a></p>
<?php else: ?>
  <table class="table table-bordered bg-white">
    <thead class="table-light">
      <tr><th>หอพัก</th><th>วัน–เวลาที่จอง</th><th>สถานะ</th><th>หมายเหตุ</th></tr>
    </thead>
    <tbody>
      <?php foreach ($bookings as $b): ?>
        <tr>
          <td><?= htmlspecialchars($b['dorm_name']) ?></td>
          <td><?= htmlspecialchars($b['booked_at']) ?></td>
          <td><span class="badge bg-<?= $badge[$b['status']] ?? 'secondary' ?>"><?= htmlspecialchars($b['status']) ?></span></td>
          <td><?= htmlspecialchars($b['note'] ?? '') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
<a href="<?= base_url('student/dashboard.php') ?>" class="btn btn-light">กลับหน้าหลัก</a>
<?php
render_footer();
