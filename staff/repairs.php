<?php
require_once __DIR__ . '/../includes/layout.php';
require_role(['Staff', 'Admin']); // เจ้าหน้าที่ + แอดมิน จัดการแจ้งซ่อมได้

$me = current_user();
$flash = '';

// อัปเดตสถานะ + บันทึกผู้รับเรื่อง
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $repairId = (int)($_POST['repair_id'] ?? 0);
    $status   = $_POST['status'] ?? '';
    $allowed  = ['แจ้งใหม่', 'กำลังดำเนินการ', 'เสร็จสิ้น'];
    if (in_array($status, $allowed, true) && $repairId) {
        $stmt = db()->prepare('UPDATE repairs SET status=?, user_id=? WHERE repair_id=?');
        $stmt->execute([$status, (int)$me['id'], $repairId]);
        $flash = 'อัปเดตสถานะเรียบร้อย';
    }
}

$rows = db()->query(
    "SELECT rp.repair_id, rp.description, rp.status, rp.created_at,
            s.name AS student_name, s.student_code, rm.room_number, d.dorm_name,
            u.name AS handler
     FROM repairs rp
     JOIN students s ON s.student_id = rp.student_id
     JOIN rooms rm   ON rm.room_id   = rp.room_id
     JOIN dorms d    ON d.dorm_id     = rm.dorm_id
     LEFT JOIN users u ON u.user_id   = rp.user_id
     ORDER BY (rp.status='เสร็จสิ้น') ASC, rp.created_at ASC"
)->fetchAll();
$badge = ['แจ้งใหม่' => 'warning text-dark', 'กำลังดำเนินการ' => 'info', 'เสร็จสิ้น' => 'success'];

render_header('จัดการแจ้งซ่อม');
?>
<h4 class="mb-3">รายการแจ้งซ่อม</h4>
<?php if ($flash): ?><div class="alert alert-success"><?= htmlspecialchars($flash) ?></div><?php endif; ?>

<?php if (!$rows): ?>
  <div class="alert alert-light border">ยังไม่มีรายการแจ้งซ่อม</div>
<?php else: ?>
  <table class="table table-bordered bg-white align-middle">
    <thead class="table-light">
      <tr><th>ผู้แจ้ง</th><th>ห้อง</th><th>ปัญหา</th><th>วันที่</th><th>สถานะ</th><th>ผู้รับเรื่อง</th><th style="min-width:230px;">อัปเดต</th></tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= htmlspecialchars($r['student_name']) ?><br><span class="text-muted small"><?= htmlspecialchars($r['student_code']) ?></span></td>
          <td><?= htmlspecialchars($r['dorm_name']) ?><br><span class="small"><?= htmlspecialchars($r['room_number']) ?></span></td>
          <td><?= htmlspecialchars($r['description']) ?></td>
          <td class="small"><?= htmlspecialchars($r['created_at']) ?></td>
          <td><span class="badge bg-<?= $badge[$r['status']] ?? 'secondary' ?>"><?= htmlspecialchars($r['status']) ?></span></td>
          <td class="small"><?= htmlspecialchars($r['handler'] ?? '-') ?></td>
          <td>
            <form method="post" class="d-flex gap-2">
              <input type="hidden" name="repair_id" value="<?= $r['repair_id'] ?>">
              <select name="status" class="form-select form-select-sm">
                <?php foreach (['แจ้งใหม่', 'กำลังดำเนินการ', 'เสร็จสิ้น'] as $opt): ?>
                  <option value="<?= $opt ?>" <?= $opt === $r['status'] ? 'selected' : '' ?>><?= $opt ?></option>
                <?php endforeach; ?>
              </select>
              <button class="btn btn-primary btn-sm">บันทึก</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
<a href="<?= base_url($me['role'] === 'Admin' ? 'admin/dashboard.php' : 'staff/dashboard.php') ?>" class="btn btn-light">กลับ</a>
<?php
render_footer();
