<?php
require_once __DIR__ . '/../includes/layout.php';
require_role(['Student']);

$sid = (int)current_user()['id'];

$stmt = db()->prepare(
    "SELECT p.payment_id, p.amount, p.type, p.method, p.payment_status, p.payment_date,
            rm.room_number, d.dorm_name
     FROM payments p
     JOIN stays st ON st.stay_id = p.stay_id
     JOIN rooms rm ON rm.room_id = st.room_id
     JOIN dorms d  ON d.dorm_id   = rm.dorm_id
     WHERE p.student_id = ? ORDER BY p.payment_id DESC"
);
$stmt->execute([$sid]);
$rows = $stmt->fetchAll();

$due = 0;
foreach ($rows as $r) {
    if ($r['payment_status'] === 'ค้างชำระ') $due += $r['amount'];
}

render_header('ค่าใช้จ่ายของฉัน');
?>
<h4 class="mb-3">ค่าใช้จ่ายของฉัน</h4>

<?php if ($due > 0): ?>
  <div class="alert alert-warning">คุณมียอดค้างชำระ <strong><?= number_format($due) ?> บาท</strong> — กรุณาติดต่อชำระที่สำนักงานหอพัก</div>
<?php elseif ($rows): ?>
  <div class="alert alert-success">ไม่มียอดค้างชำระ <i class="bi bi-check-circle"></i></div>
<?php endif; ?>

<?php if (!$rows): ?>
  <p class="text-muted">ยังไม่มีรายการค่าใช้จ่าย (ระบบจะออกบิลเมื่อคุณได้รับการจัดห้องแล้ว)</p>
<?php else: ?>
  <table class="table table-bordered bg-white align-middle">
    <thead class="table-light"><tr><th>ห้อง</th><th>ประเภท</th><th class="text-end">จำนวนเงิน</th><th>สถานะ</th><th>วันที่ชำระ</th><th>ใบเสร็จ</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= htmlspecialchars($r['dorm_name']) ?> · <?= htmlspecialchars($r['room_number']) ?></td>
          <td><?= htmlspecialchars($r['type']) ?></td>
          <td class="text-end"><?= number_format($r['amount']) ?></td>
          <td><span class="badge bg-<?= $r['payment_status'] === 'ชำระแล้ว' ? 'success' : 'danger' ?>"><?= htmlspecialchars($r['payment_status']) ?></span></td>
          <td class="small"><?= htmlspecialchars($r['payment_date'] ?? '-') ?></td>
          <td>
            <?php if ($r['payment_status'] === 'ชำระแล้ว'): ?>
              <a class="btn btn-outline-primary btn-sm" target="_blank" href="<?= base_url('admin/receipt.php?id=' . $r['payment_id']) ?>"><i class="bi bi-printer"></i> พิมพ์</a>
            <?php else: ?>—<?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
<a href="<?= base_url('student/dashboard.php') ?>" class="btn btn-light">กลับหน้าหลัก</a>
<?php
render_footer();
