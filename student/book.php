<?php
require_once __DIR__ . '/../includes/layout.php';
require_role(['Student']);

$me = current_user();
$sid = (int)$me['id'];

// gender ของนักศึกษา (ใช้กรองหอ)
$stmt = db()->prepare('SELECT gender, name, student_code FROM students WHERE student_id = ?');
$stmt->execute([$sid]);
$stu = $stmt->fetch();

// มีคำขอที่ยัง active อยู่ไหม (รออนุมัติ/อนุมัติ) — กันจองซ้ำ
$stmt = db()->prepare("SELECT booking_id, status FROM bookings
                       WHERE student_id = ? AND status IN ('รออนุมัติ','อนุมัติ')
                       ORDER BY booking_id DESC LIMIT 1");
$stmt->execute([$sid]);
$active = $stmt->fetch();

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$active) {
    $dormId = (int)($_POST['dorm_id'] ?? 0);
    // ตรวจว่าหอนี้มีจริงและตรงเพศ
    $stmt = db()->prepare('SELECT dorm_id FROM dorms WHERE dorm_id = ? AND gender = ?');
    $stmt->execute([$dormId, $stu['gender']]);
    if ($stmt->fetch()) {
        $ins = db()->prepare('INSERT INTO bookings (student_id, dorm_id) VALUES (?, ?)');
        $ins->execute([$sid, $dormId]);
        header('Location: ' . base_url('student/status.php?booked=1'));
        exit;
    }
    $msg = 'กรุณาเลือกหอพักให้ถูกต้อง';
}

// รายชื่อหอที่ตรงเพศ + ยังไม่เต็ม
$stmt = db()->prepare('SELECT dorm_id, dorm_name, capacity FROM dorms WHERE gender = ? ORDER BY dorm_name');
$stmt->execute([$stu['gender']]);
$dorms = $stmt->fetchAll();

render_header('จองหอพัก');
?>
<h4 class="mb-3">จองหอพัก</h4>

<?php if ($active): ?>
  <div class="alert alert-info">
    คุณมีคำขอจองที่สถานะ <strong><?= htmlspecialchars($active['status']) ?></strong> อยู่แล้ว
    — <a href="<?= base_url('student/status.php') ?>">ดูสถานะการจอง</a>
  </div>
<?php else: ?>
  <?php if ($msg): ?><div class="alert alert-danger"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <div class="card" style="max-width:520px;">
    <div class="card-body">
      <p class="text-muted small mb-3">
        ผู้จอง: <?= htmlspecialchars($stu['name']) ?> (<?= htmlspecialchars($stu['student_code']) ?>) ·
        เพศ: <?= $stu['gender'] === 'M' ? 'ชาย' : 'หญิง' ?>
      </p>
      <form method="post">
        <div class="mb-3">
          <label class="form-label">เลือกหอพัก (เฉพาะหอ<?= $stu['gender'] === 'M' ? 'ชาย' : 'หญิง' ?>)</label>
          <select name="dorm_id" class="form-select" required>
            <option value="">— เลือกหอพัก —</option>
            <?php foreach ($dorms as $d): ?>
              <option value="<?= $d['dorm_id'] ?>"><?= htmlspecialchars($d['dorm_name']) ?> (รับ <?= $d['capacity'] ?> คน)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <p class="text-muted small">ระบบบันทึกวัน–เวลาที่จองอัตโนมัติ เพื่อจัดลำดับแบบ “มาก่อน–ได้ก่อน”</p>
        <button class="btn btn-primary">ยืนยันการจอง</button>
        <a href="<?= base_url('student/dashboard.php') ?>" class="btn btn-light">ยกเลิก</a>
      </form>
    </div>
  </div>
<?php endif; ?>
<?php
render_footer();
