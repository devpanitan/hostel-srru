<?php
require_once __DIR__ . '/../includes/layout.php';
require_role(['Admin', 'Staff']); // เจ้าหน้าที่ดูรายงานได้ (อ่านอย่างเดียว)

$pdo = db();
$totalStudents = (int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
$residents     = (int)$pdo->query("SELECT COUNT(*) FROM stays WHERE stay_status='กำลังพัก'")->fetchColumn();
$pendingBk     = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status='รออนุมัติ'")->fetchColumn();
$beds          = (int)$pdo->query('SELECT COALESCE(SUM(capacity),0) FROM rooms')->fetchColumn();
$occupied      = (int)$pdo->query('SELECT COALESCE(SUM(occupied),0) FROM rooms')->fetchColumn();
$available     = $beds - $occupied;

$perDorm = $pdo->query(
    "SELECT d.dorm_name, d.gender,
            COUNT(r.room_id)            AS rooms,
            COALESCE(SUM(r.capacity),0) AS beds,
            COALESCE(SUM(r.occupied),0) AS occ
     FROM dorms d LEFT JOIN rooms r ON r.dorm_id = d.dorm_id
     GROUP BY d.dorm_id, d.dorm_name, d.gender
     ORDER BY d.dorm_name"
)->fetchAll();

// เตรียมข้อมูลกราฟ
$chartLabels = array_map(fn($d) => $d['dorm_name'], $perDorm);
$chartOcc    = array_map(fn($d) => (int)$d['occ'], $perDorm);
$chartFree   = array_map(fn($d) => (int)$d['beds'] - (int)$d['occ'], $perDorm);

render_header('รายงานสรุป');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="m-0">รายงานสรุปการบริหารหอพัก</h4>
  <a href="<?= base_url('admin/report_export.php') ?>" class="btn btn-success btn-sm"><i class="bi bi-download me-1"></i>Export Excel (CSV)</a>
</div>

<div class="row g-3 mb-4">
  <?php
  $cards = [
    ['นักศึกษาทั้งหมด', $totalStudents, 'primary'],
    ['เข้าพักปัจจุบัน', $residents, 'success'],
    ['เตียงว่าง', $available, 'info'],
    ['รออนุมัติ', $pendingBk, 'warning'],
  ];
  foreach ($cards as [$label, $val, $color]): ?>
    <div class="col-6 col-md-3">
      <div class="card stat-card border-<?= $color ?>"><div class="card-body text-center">
        <div class="display-6 num text-<?= $color ?>"><?= $val ?></div>
        <div class="text-muted small"><?= $label ?></div>
      </div></div>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card h-100"><div class="card-body">
      <h6 class="text-muted mb-3">เปรียบเทียบผู้พัก / เตียงว่าง แยกตามหอ</h6>
      <canvas id="dormChart" height="150"></canvas>
    </div></div>
  </div>
  <div class="col-lg-5">
    <div class="card h-100"><div class="card-body">
      <h6 class="text-muted mb-3">ภาพรวมแยกตามหอพัก</h6>
      <table class="table table-bordered mb-0">
        <thead><tr><th>หอพัก</th><th class="text-end">เตียง</th><th class="text-end">พัก</th><th class="text-end">ว่าง</th></tr></thead>
        <tbody>
          <?php foreach ($perDorm as $d): ?>
            <tr>
              <td><?= htmlspecialchars($d['dorm_name']) ?></td>
              <td class="text-end"><?= $d['beds'] ?></td>
              <td class="text-end"><?= $d['occ'] ?></td>
              <td class="text-end"><?= $d['beds'] - $d['occ'] ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot class="fw-bold"><tr><td>รวม</td><td class="text-end"><?= $beds ?></td><td class="text-end"><?= $occupied ?></td><td class="text-end"><?= $available ?></td></tr></tfoot>
      </table>
    </div></div>
  </div>
</div>
<a href="<?= base_url(current_user()['role'] === 'Admin' ? 'admin/dashboard.php' : 'staff/dashboard.php') ?>" class="btn btn-light mt-3">กลับ</a>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('dormChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($chartLabels, JSON_UNESCAPED_UNICODE) ?>,
    datasets: [
      { label: 'เข้าพัก', data: <?= json_encode($chartOcc) ?>, backgroundColor: '#1a3a6b' },
      { label: 'ว่าง',   data: <?= json_encode($chartFree) ?>, backgroundColor: '#c9a227' }
    ]
  },
  options: {
    responsive: true,
    plugins: { legend: { position: 'bottom' } },
    scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } } }
  }
});
</script>
<?php
render_footer();
