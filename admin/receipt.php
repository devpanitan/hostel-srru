<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['Admin', 'Staff', 'Student']);

$me  = current_user();
$pid = (int)($_GET['id'] ?? 0);

$stmt = db()->prepare(
    "SELECT p.payment_id, p.amount, p.type, p.method, p.payment_status, p.payment_date,
            s.student_id, s.name AS student_name, s.student_code, s.faculty,
            rm.room_number, d.dorm_name
     FROM payments p
     JOIN students s ON s.student_id = p.student_id
     JOIN stays st  ON st.stay_id   = p.stay_id
     JOIN rooms rm  ON rm.room_id   = st.room_id
     JOIN dorms d   ON d.dorm_id     = rm.dorm_id
     WHERE p.payment_id = ?"
);
$stmt->execute([$pid]);
$p = $stmt->fetch();

if (!$p) { http_response_code(404); exit('ไม่พบใบเสร็จ'); }
// นักศึกษาดูได้เฉพาะของตน
if ($me['role'] === 'Student' && (int)$p['student_id'] !== (int)$me['id']) {
    http_response_code(403); exit('ไม่มีสิทธิ์');
}
$no = 'R' . str_pad((string)$p['payment_id'], 6, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <title>ใบเสร็จ <?= $no ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    *{font-family:'Sarabun',sans-serif;box-sizing:border-box}
    body{background:#eef1f6;margin:0;padding:24px;color:#233044}
    .sheet{max-width:680px;margin:0 auto;background:#fff;border:1px solid #dce3ee;border-radius:10px;overflow:hidden}
    .head{background:#1a3a6b;color:#fff;padding:22px 28px;display:flex;justify-content:space-between;align-items:center}
    .head h2{margin:0;font-size:19px}
    .head .sub{opacity:.8;font-size:13px}
    .head .no{text-align:right;font-size:13px}
    .body{padding:28px}
    .row{display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px dashed #e3e8f0;font-size:15px}
    .row .k{color:#7a869a}
    .total{margin-top:18px;background:#f4f6fa;border-radius:8px;padding:16px 20px;display:flex;justify-content:space-between;align-items:center}
    .total .amt{font-size:26px;font-weight:700;color:#1a3a6b}
    .stamp{display:inline-block;margin-top:14px;border:2px solid #2e7d32;color:#2e7d32;border-radius:6px;padding:4px 14px;font-weight:700;transform:rotate(-4deg)}
    .stamp.unpaid{border-color:#c0392b;color:#c0392b}
    .foot{padding:16px 28px;color:#9aa0b5;font-size:12px;text-align:center;border-top:1px solid #eef1f6}
    .actions{max-width:680px;margin:16px auto 0;text-align:center}
    .btn{display:inline-block;background:#1a3a6b;color:#fff;text-decoration:none;padding:9px 22px;border-radius:7px;border:0;font-size:14px;cursor:pointer}
    .btn.light{background:#e9edf4;color:#1a3a6b;margin-left:8px}
    @media print{ body{background:#fff;padding:0} .actions{display:none} .sheet{border:0} }
  </style>
</head>
<body>
  <div class="sheet">
    <div class="head">
      <div>
        <h2>ใบเสร็จรับเงิน</h2>
        <div class="sub">หอพักนักศึกษา มหาวิทยาลัยราชภัฏสุรินทร์</div>
      </div>
      <div class="no">เลขที่ <?= $no ?><br><?= htmlspecialchars($p['payment_date'] ?? '-') ?></div>
    </div>
    <div class="body">
      <div class="row"><span class="k">ชื่อนักศึกษา</span><span><?= htmlspecialchars($p['student_name']) ?></span></div>
      <div class="row"><span class="k">รหัสนักศึกษา</span><span><?= htmlspecialchars($p['student_code']) ?></span></div>
      <div class="row"><span class="k">คณะ</span><span><?= htmlspecialchars($p['faculty'] ?? '-') ?></span></div>
      <div class="row"><span class="k">หอพัก / ห้อง</span><span><?= htmlspecialchars($p['dorm_name'] . ' · ' . $p['room_number']) ?></span></div>
      <div class="row"><span class="k">รายการ</span><span>ค่าหอพัก (<?= htmlspecialchars($p['type']) ?>)</span></div>
      <div class="row"><span class="k">วิธีชำระ</span><span><?= htmlspecialchars($p['method']) ?></span></div>
      <div class="total">
        <span>ยอดชำระทั้งสิ้น</span>
        <span class="amt"><?= number_format($p['amount']) ?> บาท</span>
      </div>
      <?php if ($p['payment_status'] === 'ชำระแล้ว'): ?>
        <div class="stamp">✓ ชำระเงินแล้ว</div>
      <?php else: ?>
        <div class="stamp unpaid">ยังไม่ชำระเงิน</div>
      <?php endif; ?>
    </div>
    <div class="foot">เอกสารนี้ออกจากระบบจัดการหอพักนักศึกษา · พิมพ์เมื่อ <?= date('d/m/Y H:i') ?></div>
  </div>
  <div class="actions">
    <button class="btn" onclick="window.print()">🖨 พิมพ์ / บันทึก PDF</button>
    <a class="btn light" href="javascript:history.back()">กลับ</a>
  </div>
</body>
</html>
