<?php
require_once __DIR__ . '/../includes/layout.php';
require_role(['Admin']);

const FLAT_FEE = 2800; // ค่าหอเหมาจ่ายต่อคน (ครอบคลุมค่าเช่า+น้ำ+ไฟ)
$pdo = db();
$flash = '';
$flashType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'generate') {
        // ออกบิลให้ผู้เข้าพักทุกคนที่ยังไม่มีบิล
        $stays = $pdo->query(
            "SELECT s.stay_id, s.student_id FROM stays s
             WHERE s.stay_status='กำลังพัก'
               AND NOT EXISTS (SELECT 1 FROM payments p WHERE p.stay_id = s.stay_id)"
        )->fetchAll();
        $ins = $pdo->prepare("INSERT INTO payments (stay_id, student_id, amount, type, method, payment_status)
                              VALUES (?,?,?, 'เหมาจ่าย','โอน','ค้างชำระ')");
        foreach ($stays as $st) {
            $ins->execute([$st['stay_id'], $st['student_id'], FLAT_FEE]);
        }
        $flash = 'ออกบิลใหม่ ' . count($stays) . ' รายการ';
        if (!$stays) { $flash = 'ผู้เข้าพักทุกคนมีบิลแล้ว'; $flashType = 'secondary'; }

    } elseif ($action === 'mark_paid') {
        $pid = (int)($_POST['payment_id'] ?? 0);
        $method = ($_POST['method'] ?? 'โอน') === 'เงินสด' ? 'เงินสด' : 'โอน';
        $stmt = $pdo->prepare("UPDATE payments SET payment_status='ชำระแล้ว', method=?, payment_date=CURDATE() WHERE payment_id=?");
        $stmt->execute([$method, $pid]);
        $flash = 'บันทึกการชำระเรียบร้อย';

    } elseif ($action === 'mark_unpaid') {
        $pid = (int)($_POST['payment_id'] ?? 0);
        $pdo->prepare("UPDATE payments SET payment_status='ค้างชำระ', payment_date=NULL WHERE payment_id=?")->execute([$pid]);
        $flash = 'เปลี่ยนเป็นค้างชำระแล้ว';
        $flashType = 'secondary';
    }
}

$rows = $pdo->query(
    "SELECT p.payment_id, p.amount, p.method, p.payment_status, p.payment_date,
            s.name AS student_name, s.student_code, rm.room_number, d.dorm_name
     FROM payments p
     JOIN students s ON s.student_id = p.student_id
     JOIN stays st   ON st.stay_id   = p.stay_id
     JOIN rooms rm   ON rm.room_id   = st.room_id
     JOIN dorms d    ON d.dorm_id     = rm.dorm_id
     ORDER BY (p.payment_status='ชำระแล้ว') ASC, p.payment_id DESC"
)->fetchAll();

$sumDue  = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_status='ค้างชำระ'")->fetchColumn();
$sumPaid = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_status='ชำระแล้ว'")->fetchColumn();

render_header('ค่าใช้จ่าย/ชำระเงิน');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="m-0">ค่าใช้จ่าย / การชำระเงิน</h4>
  <form method="post"><input type="hidden" name="action" value="generate">
    <button class="btn btn-primary btn-sm">ออกบิลเหมาจ่าย (<?= number_format(FLAT_FEE) ?> บาท/คน)</button>
  </form>
</div>
<?php if ($flash): ?><div class="alert alert-<?= $flashType ?>"><?= htmlspecialchars($flash) ?></div><?php endif; ?>

<div class="row g-3 mb-3">
  <div class="col-6 col-md-3"><div class="card border-danger"><div class="card-body text-center">
    <div class="h4 text-danger mb-0"><?= number_format($sumDue) ?></div><div class="small text-muted">ค้างชำระ (บาท)</div></div></div></div>
  <div class="col-6 col-md-3"><div class="card border-success"><div class="card-body text-center">
    <div class="h4 text-success mb-0"><?= number_format($sumPaid) ?></div><div class="small text-muted">ชำระแล้ว (บาท)</div></div></div></div>
</div>

<?php if (!$rows): ?>
  <div class="alert alert-light border">ยังไม่มีบิล — กดปุ่ม “ออกบิลเหมาจ่าย” เพื่อสร้างบิลให้ผู้เข้าพัก</div>
<?php else: ?>
  <table class="table table-bordered bg-white align-middle">
    <thead class="table-light">
      <tr><th>นักศึกษา</th><th>ห้อง</th><th class="text-end">จำนวนเงิน</th><th>สถานะ</th><th>วิธี/วันที่</th><th style="min-width:220px;">ดำเนินการ</th></tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $p): ?>
        <tr>
          <td><?= htmlspecialchars($p['student_name']) ?><br><span class="text-muted small"><?= htmlspecialchars($p['student_code']) ?></span></td>
          <td><?= htmlspecialchars($p['dorm_name']) ?> · <?= htmlspecialchars($p['room_number']) ?></td>
          <td class="text-end"><?= number_format($p['amount']) ?></td>
          <td>
            <span class="badge bg-<?= $p['payment_status'] === 'ชำระแล้ว' ? 'success' : 'danger' ?>"><?= htmlspecialchars($p['payment_status']) ?></span>
          </td>
          <td class="small"><?= $p['payment_status'] === 'ชำระแล้ว' ? htmlspecialchars($p['method'] . ' · ' . $p['payment_date']) : '-' ?></td>
          <td>
            <?php if ($p['payment_status'] === 'ค้างชำระ'): ?>
              <form method="post" class="d-flex gap-2">
                <input type="hidden" name="action" value="mark_paid">
                <input type="hidden" name="payment_id" value="<?= $p['payment_id'] ?>">
                <select name="method" class="form-select form-select-sm" style="width:auto;">
                  <option value="โอน">โอน</option><option value="เงินสด">เงินสด</option>
                </select>
                <button class="btn btn-success btn-sm">รับชำระ</button>
              </form>
            <?php else: ?>
              <div class="d-flex gap-2">
                <a class="btn btn-outline-primary btn-sm" target="_blank" href="<?= base_url('admin/receipt.php?id=' . $p['payment_id']) ?>"><i class="bi bi-printer"></i> ใบเสร็จ</a>
                <form method="post">
                  <input type="hidden" name="action" value="mark_unpaid">
                  <input type="hidden" name="payment_id" value="<?= $p['payment_id'] ?>">
                  <button class="btn btn-outline-secondary btn-sm">ยกเลิกการชำระ</button>
                </form>
              </div>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
<a href="<?= base_url('admin/dashboard.php') ?>" class="btn btn-light">กลับแดชบอร์ด</a>
<?php
render_footer();
