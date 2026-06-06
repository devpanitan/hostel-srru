<?php
// includes/auth.php - authentication + role-based access guard
require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Try login: match email in users (Admin/Staff) first, then student_code in students.
function attempt_login(string $username, string $password): bool
{
    $username = trim($username);

    // 1) Staff/Admin - login by email
    $stmt = db()->prepare('SELECT user_id, name, password, role FROM users WHERE email = ?');
    $stmt->execute([$username]);
    $u = $stmt->fetch();
    if ($u && password_verify($password, $u['password'])) {
        set_session((int)$u['user_id'], $u['name'], $u['role']);
        return true;
    }

    // 2) Student - login by student_code
    $stmt = db()->prepare('SELECT student_id, name, password FROM students WHERE student_code = ?');
    $stmt->execute([$username]);
    $s = $stmt->fetch();
    if ($s && password_verify($password, $s['password'])) {
        set_session((int)$s['student_id'], $s['name'], 'Student');
        return true;
    }

    return false;
}

function set_session(int $id, string $name, string $role): void
{
    session_regenerate_id(true); // prevent session fixation
    $_SESSION['uid']  = $id;
    $_SESSION['name'] = $name;
    $_SESSION['role'] = $role; // Admin | Staff | Student
}

function current_user(): ?array
{
    if (empty($_SESSION['uid'])) {
        return null;
    }
    return ['id' => $_SESSION['uid'], 'name' => $_SESSION['name'], 'role' => $_SESSION['role']];
}

function logout(): void
{
    $_SESSION = [];
    session_destroy();
}

// Require login, and optionally a specific role; otherwise redirect / 403.
function require_role(array $roles = []): void
{
    $user = current_user();
    if (!$user) {
        header('Location: ' . base_url('login.php'));
        exit;
    }
    if ($roles && !in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('403 - no permission');
    }
}

// Dashboard URL for a given role.
function dashboard_for(string $role): string
{
    return match ($role) {
        'Admin'   => base_url('admin/dashboard.php'),
        'Staff'   => base_url('staff/dashboard.php'),
        'Student' => base_url('student/dashboard.php'),
        default   => base_url('login.php'),
    };
}

// Auto-detect the app root URL path so links work whether the app is served
// at the web root (e.g. http://localhost:8080/) or in a subfolder.
// Works for CAMPP/Caddy and XAMPP.
function base_url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
        $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
        if ($docRoot && str_starts_with($appRoot, $docRoot)) {
            $base = rtrim(substr($appRoot, strlen($docRoot)), '/'); // "" or "/hostel"
        } else {
            $base = '';
        }
    }
    return $base . '/' . ltrim($path, '/');
}
