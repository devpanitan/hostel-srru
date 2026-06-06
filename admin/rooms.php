<?php
require_once __DIR__ . '/../includes/layout.php';
require_role(['Admin']);

$pdo = db();
$flash = '';
$flashType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add_dorm') {
            $name = trim($_POST['dorm_name'] ?? '');
            $gender = ($_POST['gender'] ?? 'M') === 'F' ? 'F' : 'M';
            $cap = max(0, (int)($_POST['capacity'] ?? 0));
            if ($name === '') throw new RuntimeException('กรุณากรอกชื่อหอ');
            $st = $pdo->prepare('INSERT INTO dorms (dorm_name, gender, capacity) VALUES (?,?,?)');
            $st->execute([$name, $gender, $cap]);
            $flash = 'เพิ่มหอพักเรียบร้อย';

        } elseif ($action === 'add_room') {
            $dormId = (int)($_POST['dorm_id'] ?? 0);
            $num = trim($_POST['room_number'] ?? '');
            $cap = max(1, (int)($_POST['capacity'] ?? 1));
            if ($num === '' || !$dormId) throw new RuntimeException('กรอกข้อมูลห้องไม่ครบ');
            $st = $pdo->prepare("INSERT INTO rooms (dorm_id, room_number, capacity, occupied, status) VALUES (?,?,?,0,'ว่าง')");
            $st->execute([$dormId, $num, $cap]);
            $flash = 'เพิ่มห้องเรียบร้อย';

        } elseif ($action === 'toggle_status') {
            $roomId = (int)($_POST['room_id'] ?? 0);
            $st = $pdo->prepare('SELECT capacity, occupied, status FROM rooms WHERE room_id=?');
            $st->execute([$roomId]);
            $r = $st->fetch();
            if ($r) {
                // สลับ ปิดปรับปรุง <-> เปิด (สถานะว่าง/เต็มคำนวณจากจำนวนผู้พัก)
                if ($r['status'] === 'ปิดปรับปรุง') {
                    $new = ($r['occupied'] >= $r['capacity']) ? 'เต็ม' : 'ว่าง';
                } else {
                    $new = 'ปิดปรับปรุง';
                }
                $pdo->prepare('UPDATE rooms SET status=? WHERE room_id=?')->execute([$new, $roomId]);
                $flash = 'อัปเดตสถานะห้องเรียบร้อย';
            }

        } elseif ($action === 'delete_room') {
            $roomId = (int)($_POST['room_id'] ?? 0);
            $st = $pdo->prepare('SELECT occupied FROM rooms WHERE room_id=?');
            $st->execute([$roomId]);
            $r = $st->fetch();
            if (!$r) throw new RuntimeException('ไม่พบห้อง');
            if ($r['occupied'] > 0) throw new RuntimeException('ลบไม่ได้: ยังมีผู้เข้าพักในห้องนี้');
            $pdo->prepare('DELETE FROM rooms WHERE room_id=?')->execute([$roomId]);
            $flash = 'ลบห้องเรียบร้อย';
        }
    } catch (Throwable $e) {
        $flash = $e->getMessage();
        $flashType = 'danger';
    }
}

$dorms = $pdo->query('SELECT dorm_id, dorm_name, gender, capacity FROM dorms ORDER BY dorm_name')->fetchAll();
$roomsByDorm = [];
foreach ($pdo->query('SELECT room_id, dorm_id, room_number, capacity, occupied, status FROM rooms ORDER BY room_number')->fetchAll() as $r) {
    $roomsByDorm[$r['dorm_id']][] = $r;
}
$badge = ['ว่าง' => 'success', 'เต็ม' => 'danger', 'ปิดปรับปรุง' => 'secondary'];

render_header('จัดการห้อง/หอพัก');
?>
<h4 class="mb-3">จัดการห้อง / หอพัก</h4>
<?php if ($flash): ?><div class="alert alert-<?= $flashType ?>"><?= htmlspecialchars($flash) ?></div><?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-md-6">
    <div class="card"><div class="card-body">
      <h6>เพิ่มหอพัก</h6>
      <form method="post" class="row g-2">
        <input type="hidden" name="action" value="add_dorm">
        <div class="col-12"><input name="dorm_name" class="form-control form-control-sm" placeholder="ชื่อหอ เช่น หอพักหญิง 4" required></div>
        <div class="col-6">
          <select name="gender" class="form-select form-select-sm"><option value="M">ชาย</option><option value="F">หญิง</option></select>
        </div>
        <div class="col-6"><input name="capacity" type="number" min="0" class="form-control form-control-sm" placeholder="ความจุ"></div>
        <div class="col-12"><button class="btn btn-primary btn-sm">เพิ่มหอ</button></div>
      </form>
    </div></div>
  </div>
  <div class="col-md-6">
    <div class="card"><div class="card-body">
      <h6>เพิ่มห้องพัก</h6>
      <form method="post" class="row g-2">
        <input type="hidden" name="action" value="add_room">
        <div class="col-12">
          <select name="dorm_id" class="form-select form-select-sm" required>
            <option value="">— เลือกหอ —</option>
            <?php foreach ($dorms as $d): ?>
              <option value="<?= $d['dorm_id'] ?>"><?= htmlspecialchars($d['dorm_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-7"><input name="room_number" class="form-control form-control-sm" placeholder="เลขห้อง เช่น A103" required></div>
        <div class="col-5"><input name="capacity" type="number" min="1" value="4" class="form-control form-control-sm" placeholder="จำนวนเตียง"></div>
        <div class="col-12"><button class="btn btn-primary btn-sm">เพิ่มห้อง</button></div>
      </form>
    </div></div>
  </div>
</div>

<?php foreach ($dorms as $d): ?>
  <h6 class="text-muted mt-3"><?= htmlspecialchars($d['dorm_name']) ?> (<?= $d['gender'] === 'M' ? 'ชาย' : 'หญิง' ?> · รับ <?= $d['capacity'] ?> คน)</h6>
  <table class="table table-sm table-bordered bg-white align-middle">
    <thead class="table-light"><tr><th>ห้อง</th><th class="text-center">ผู้พัก</th><th>สถานะ</th><th style="width:220px;">จัดการ</th></tr></thead>
    <tbody>
      <?php foreach ($roomsByDorm[$d['dorm_id']] ?? [] as $r): ?>
        <tr>
          <td><?= htmlspecialchars($r['room_number']) ?></td>
          <td class="text-center"><?= $r['occupied'] ?>/<?= $r['capacity'] ?></td>
          <td><span class="badge bg-<?= $badge[$r['status']] ?? 'secondary' ?>"><?= htmlspecialchars($r['status']) ?></span></td>
          <td>
            <form method="post" class="d-inline">
              <input type="hidden" name="action" value="toggle_status">
              <input type="hidden" name="room_id" value="<?= $r['room_id'] ?>">
              <button class="btn btn-outline-secondary btn-sm"><?= $r['status'] === 'ปิดปรับปรุง' ? 'เปิดใช้' : 'ปิดปรับปรุง' ?></button>
            </form>
            <?php if ($r['occupied'] == 0): ?>
              <form method="post" class="d-inline" onsubmit="return confirm('ลบห้องนี้?');">
                <input type="hidden" name="action" value="delete_room">
                <input type="hidden" name="room_id" value="<?= $r['room_id'] ?>">
                <button class="btn btn-outline-danger btn-sm">ลบ</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($roomsByDorm[$d['dorm_id']])): ?>
        <tr><td colspan="4" class="text-muted">ยังไม่มีห้องในหอนี้</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
<?php endforeach; ?>

<a href="<?= base_url('admin/dashboard.php') ?>" class="btn btn-light">กลับแดชบอร์ด</a>
<?php
render_footer();
