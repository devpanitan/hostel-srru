<?php
require_once __DIR__ . '/../includes/layout.php';
require_role(['Admin']);

$adminId = (int)current_user()['id'];
$flash = '';
$flashType = 'success';

// ---------- จัดการ POST: อนุมัติ+จัดห้อง / ปฏิเสธ ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action'] ?? '';
    $bookingId = (int)($_POST['booking_id'] ?? 0);

    if ($action === 'reject') {
        $note = trim($_POST['note'] ?? '');
        $stmt = db()->prepare("UPDATE bookings SET status='ปฏิเสธ', reviewed_by=?, note=?
                               WHERE booking_id=? AND status='รออนุมัติ'");
        $stmt->execute([$adminId, $note, $bookingId]);
        $flash = 'ปฏิเสธคำขอเรียบร้อย';
        $flashType = 'secondary';
    }

    if ($action === 'approve') {
        $roomId = (int)($_POST['room_id'] ?? 0);
        $pdo = db();
        try {
            $pdo->beginTransaction();

            // ล็อกแถวห้อง กัน race condition (จองห้องเดียวซ้อน)
            $st = $pdo->prepare('SELECT room_id, capacity, occupied FROM rooms WHERE room_id=? FOR UPDATE');
            $st->execute([$roomId]);
            $room = $st->fetch();

            // ดึงคำขอ + ตรวจว่ายังรออนุมัติ
            $st = $pdo->prepare("SELECT student_id FROM bookings WHERE booking_id=? AND status='รออนุมัติ' FOR UPDATE");
            $st->execute([$bookingId]);
            $bk = $st->fetch();

            if (!$room || !$bk) {
                throw new RuntimeException('ข้อมูลไม่ถูกต้องหรือถูกดำเนินการไปแล้ว');
            }
            if ($room['occupied'] >= $room['capacity']) {
                throw new RuntimeException('ห้องนี้เต็มแล้ว');
            }

            // สร้างการเข้าพัก
            $st = $pdo->prepare("INSERT INTO stays (booking_id, student_id, room_id, user_id, check_in, stay_status)
                                 VALUES (?,?,?,?,CURDATE(),'กำลังพัก')");
            $st->execute([$bookingId, $bk['student_id'], $roomId, $adminId]);

            // อัปเดตจำนวนผู้พัก + สถานะห้อง
            $newOcc = $room['occupied'] + 1;
            $newStatus = ($newOcc >= $room['capacity']) ? 'เต็ม' : 'ว่าง';
            $st = $pdo->prepare('UPDATE rooms SET occupied=?, status=? WHERE room_id=?');
            $st->execute([$newOcc, $newStatus, $roomId]);

            // อัปเดตสถานะคำขอ
            $st = $pdo->prepare("UPDATE bookings SET status='อนุมัติ', reviewed_by=? WHERE booking_id=?");
            $st->execute([$adminId, $bookingId]);

            $pdo->commit();
            $flash = 'อนุมัติและจัดห้องเรียบร้อย';
        } catch (Throwable $e) {
            $pdo->rollBack();
            $flash = 'ทำรายการไม่สำเร็จ: ' . $e->getMessage();
            $flashType = 'danger';
        }
    }
}

// ---------- คิวคำขอที่รออนุมัติ เรียงตามเวลา (มาก่อน–ได้ก่อน) ----------
$pending = db()->query(
    "SELECT b.booking_id, b.booked_at, b.dorm_id, d.dorm_name,
            s.name AS student_name, s.student_code, s.gender
     FROM bookings b
     JOIN students s ON s.student_id = b.student_id
     JOIN dorms d    ON d.dorm_id    = b.dorm_id
     WHERE b.status = 'รออนุมัติ'
     ORDER BY b.booked_at ASC"
)->fetchAll();

// ห้องว่างของแต่ละหอ (สำหรับ dropdown จัดห้อง)
$roomsByDorm = [];
foreach (db()->query("SELECT room_id, dorm_id, room_number, capacity, occupied
                      FROM rooms WHERE status <> 'ปิดปรับปรุง' AND occupied < capacity
                      ORDER BY room_number")->fetchAll() as $r) {
    $roomsByDorm[$r['dorm_id']][] = $r;
}

render_header('คิวอนุมัติการจอง');
?>
<h4 class="mb-3">คิวอนุมัติการจอง (เรียงตามเวลา–มาก่อนได้ก่อน)</h4>

<?php if ($flash): ?>
  <div class="alert alert-<?= $flashType ?>"><?= htmlspecialchars($flash) ?></div>
<?php endif; ?>

<?php if (!$pending): ?>
  <div class="alert alert-light border">ไม่มีคำขอที่รออนุมัติ</div>
<?php else: ?>
  <table class="table table-bordered bg-white align-middle">
    <thead class="table-light">
      <tr><th>#</th><th>นักศึกษา</th><th>หอที่ขอ</th><th>เวลาจอง</th><th style="min-width:320px;">ดำเนินการ</th></tr>
    </thead>
    <tbody>
      <?php foreach ($pending as $i => $b): ?>
        <?php $rooms = $roomsByDorm[$b['dorm_id']] ?? []; ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><?= htmlspecialchars($b['student_name']) ?><br>
              <span class="text-muted small"><?= htmlspecialchars($b['student_code']) ?> · <?= $b['gender'] === 'M' ? 'ชาย' : 'หญิง' ?></span></td>
          <td><?= htmlspecialchars($b['dorm_name']) ?></td>
          <td class="small"><?= htmlspecialchars($b['booked_at']) ?></td>
          <td>
            <!-- อนุมัติ + เลือกห้อง -->
            <form method="post" class="d-flex gap-2 mb-2">
              <input type="hidden" name="action" value="approve">
              <input type="hidden" name="booking_id" value="<?= $b['booking_id'] ?>">
              <select name="room_id" class="form-select form-select-sm" required <?= $rooms ? '' : 'disabled' ?>>
                <option value="">— เลือกห้องว่าง —</option>
                <?php foreach ($rooms as $r): ?>
                  <option value="<?= $r['room_id'] ?>">ห้อง <?= htmlspecialchars($r['room_number']) ?> (<?= $r['occupied'] ?>/<?= $r['capacity'] ?>)</option>
                <?php endforeach; ?>
              </select>
              <button class="btn btn-success btn-sm" <?= $rooms ? '' : 'disabled' ?>>อนุมัติ</button>
            </form>
            <?php if (!$rooms): ?><div class="text-danger small mb-2">ไม่มีห้องว่างในหอนี้</div><?php endif; ?>
            <!-- ปฏิเสธ -->
            <form method="post" class="d-flex gap-2">
              <input type="hidden" name="action" value="reject">
              <input type="hidden" name="booking_id" value="<?= $b['booking_id'] ?>">
              <input type="text" name="note" class="form-control form-control-sm" placeholder="เหตุผล (ถ้ามี)">
              <button class="btn btn-outline-danger btn-sm">ปฏิเสธ</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
<a href="<?= base_url('admin/dashboard.php') ?>" class="btn btn-light">กลับแดชบอร์ด</a>
<?php
render_footer();
