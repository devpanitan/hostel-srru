<?php
require_once __DIR__ . '/includes/auth.php';

// ล็อกอินอยู่แล้ว → เด้งไป dashboard ตาม role
if ($u = current_user()) {
    header('Location: ' . dashboard_for($u['role']));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    if (attempt_login($username, $password)) {
        header('Location: ' . dashboard_for(current_user()['role']));
        exit;
    }
    $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>เข้าสู่ระบบ | หอพักนักศึกษา ม.ราชภัฏสุรินทร์</title>
  <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= base_url('assets/theme.css') ?>" rel="stylesheet">
</head>
<body>
  <div class="login-wrap">
    <div class="login-card">
      <div class="head">
        <div class="logo"><i class="bi bi-building"></i></div>
        <h5 class="mb-1 fw-bold">ระบบจัดการหอพักนักศึกษา</h5>
        <div style="opacity:.8;font-size:13px;">มหาวิทยาลัยราชภัฏสุรินทร์</div>
      </div>
      <div class="body">
        <?php if ($error): ?>
          <div class="alert alert-danger py-2 d-flex align-items-center gap-2"><i class="bi bi-exclamation-circle"></i><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" autocomplete="off">
          <div class="mb-3">
            <label class="form-label fw-500">ผู้ใช้งาน</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-person"></i></span>
              <input type="text" name="username" class="form-control" required placeholder="รหัสนักศึกษา หรือ อีเมลเจ้าหน้าที่">
            </div>
            <div class="form-text">นักศึกษา: ใช้รหัสนักศึกษา · เจ้าหน้าที่/แอดมิน: ใช้อีเมล</div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-500">รหัสผ่าน</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-lock"></i></span>
              <input type="password" name="password" class="form-control" required>
            </div>
          </div>
          <button class="btn btn-primary w-100"><i class="bi bi-box-arrow-in-right me-1"></i>เข้าสู่ระบบ</button>
        </form>
        <p class="text-center text-muted small mt-3 mb-0">
          ทดสอบ: 64123456 / student123 · admin@srru.ac.th / admin123
        </p>
      </div>
    </div>
  </div>
</body>
</html>
