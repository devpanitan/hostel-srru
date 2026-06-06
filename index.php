<?php
require_once __DIR__ . '/includes/auth.php';
$u = current_user();
header('Location: ' . ($u ? dashboard_for($u['role']) : base_url('login.php')));
exit;
