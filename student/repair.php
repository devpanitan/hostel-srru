<?php
require_once __DIR__ . '/../includes/layout.php';
require_role(['Student']);

$sid = (int)current_user()['id'];

// หาห้องปัจจุบันของนักศึกษา (ต้องมีห้องถึงจะแจ้งซ่อมได้)
$stmt = db()->prepare("SELECT s.room_id, r.room_number, d.dorm_name
                       FROM stays s JOIN rooms r ON r.room_id = s.room_id
                       JOIN dorms d ON d.dorm_id = r.dorm_id
                       WHERE s.student_id = ? AND s.stay_status = 'กำลังพัก'
                       ORDER BY s.stay_id DESC LIMIT 1");
$stmt->execute([$sid]);
$room = $stmt->fetch();

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $room) {
    $desc = trim($_POST['description'] ?? '');
    if ($desc !== '') {
        $ins = db()->prepare("INSERT INTO repairs (student_id, room_id, description, status)
                              VALUES (?,?,?, 'แจ้งใหม่')");
        $ins->execute([$sid, $room['room_id'], $desc]);
        header('Location: ' . base_url('student/repair.php?ok=1'));
        exit;
    }
    $msg = 'กรุณากรอกรายละเอียดปัญหา';
}

// รายการแจ้งซ่อมของตน
$stmt = db()->prepare("SELECT r.description, r.status, r.created_at, rm.room_number
                       FROM repairs r JOIN rooms rm ON rm.room_id = r.room_id
                       WHERE r.student_id = ? ORDER BY r.repair_id DESC");
$stmt->execute([$sid]);
$list = $stmt->fetchAll();
$badge = ['แจ้งใหม่' => 'warning text-dark', 'กำลังดำเนินการ' => 'info', 'เสร็จสิ้น' => 'success'];

render_header('แจ้งซ่อม');
?>
<h4 class="mb-3">แจ้งซ่อม</h4>
<?php if (isset($_GET['ok'])): ?><div class="alert alert-success">ส่งเรื่องแจ้งซ่อมเรียบร้อย</div><?php endif; ?>
<?php if ($msg): ?><div class="alert alert-danger"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

<?php if (!$room): ?>
  <div class="alert alert-warning">คุณยังไม่มีห้องพัก จึงยังแจ้งซ่อมไม่ได้ — ต้องได้รับการจัดห้องก่อน</div>
<?php else: ?>
  <div class="card mb-4" style="max-width:560px;">
    <div class="card-body">
      <p class="text-muted small mb-2">ห้องของคุณ: <?= htmlspecialchars($room['dorm_name']) ?> ห้อง <?= htmlspecialchars($room['room_number']) ?></p>
      <form method="post">
        <div class="mb-3">
          <label class="form-label">รายละเอียดปัญหา</label>
          <textarea name="description" class="form-control" rows="3" placeholder="เช่น หลอดไฟเสีย, ก๊อกน้ำรั่ว, แอร์ไม่เย็น" required></textarea>
        </div>
        <button class="btn btn-primary">ส่งแจ้งซ่อม</button>
        <a href="<?= base_url('student/dashboard.php') ?>" class="btn btn-light">กลับ</a>
      </form>
    </div>
  </div>
<?php endif; ?>

<h6 class="text-muted">รายการแจ้งซ่อมของฉัน</h6>
<?php if (!$list): ?>
  <p class="text-muted">ยังไม่มีรายการ</p>
<?php else: ?>
  <table class="table table-bordered bg-white">
    <thead class="table-light"><tr><th>ห้อง</th><th>รายละเอียด</th><th>วันที่แจ้ง</th><th>สถานะ</th></tr></thead>
    <tbody>
      <?php foreach ($list as $r): ?>
        <tr>
          <td><?= htmlspecialchars($r['room_number']) ?></td>
          <td><?= htmlspecialchars($r['description']) ?></td>
          <td class="small"><?= htmlspecialchars($r['created_at']) ?></td>
          <td><span class="badge bg-<?= $badge[$r['status']] ?? 'secondary' ?>"><?= htmlspecialchars($r['status']) ?></span></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
<?php
render_footer();
