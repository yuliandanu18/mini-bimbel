<?php

// config.php - DB connection and basic settings
$DB_HOST = '127.0.0.1';
$DB_NAME = 'mini_bimbel';
$DB_USER = 'root';
$DB_PASS = '';

try {
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}

session_start();

function is_logged_in() { return isset($_SESSION['user']); }
function current_user() { return $_SESSION['user'] ?? null; }
function require_login() { if (!is_logged_in()) { header("Location: index.php"); exit; } }
function has_role($role) { return is_logged_in() && $_SESSION['user']['role'] === $role; }
function any_role($roles) { return is_logged_in() && in_array($_SESSION['user']['role'], $roles); }

/* ==== RBAC: permissions map ==== */
const PERMISSIONS = [
  // aksi → peran yang boleh
  'dashboard.view'            => ['admin','kepala_keuangan','kepala_akademik','walas','guru'],

  // user management
  'users.manage'              => ['admin'],

  // jadwal
  'schedule.create'           => ['admin','kepala_akademik'],
  'schedule.submit'           => ['admin','kepala_akademik'],
  'schedule.view'             => ['admin','kepala_akademik','kepala_keuangan','walas','guru'],
  'schedule.approve'          => ['admin','kepala_keuangan'],

  // absensi
  'attendance.teacher'        => ['admin','guru'],
  'attendance.student'        => ['admin','walas'],
  'attendance.view'           => ['admin','kepala_akademik','walas','guru','kepala_keuangan'],

  // poin siswa
  'points.manage'             => ['admin','kepala_akademik','walas'],
  'points.view'               => ['admin','kepala_akademik','walas'],

  // payroll & wallet
  'payroll.run'               => ['admin','kepala_keuangan'],
  'wallet.withdraw.approve'   => ['admin','kepala_keuangan'],
  'wallet.self'               => ['admin','kepala_keuangan','kepala_akademik','walas','guru'],
  

  // laporan
  'report.view'               => ['admin','kepala_keuangan','kepala_akademik'],
];

function can($permission) {
  $u = current_user();
  if (!$u) return false;
  $role = $u['role'] ?? '';
  return in_array($role, PERMISSIONS[$permission] ?? [], true);
}
function require_perm($permission) {
  if (!can($permission)) { http_response_code(403); die('Forbidden'); }
}

/* ==== Audit log sederhana ==== */
function log_action($action, $meta = []) {
  try {
    global $pdo;
    $uid = current_user()['id'] ?? null;
    $ip  = $_SERVER['REMOTE_ADDR'] ?? 'cli';
    $ua  = substr($_SERVER['HTTP_USER_AGENT'] ?? '-', 0, 190);
    $pdo->prepare("INSERT INTO audit_logs(user_id, action, meta, ip, ua) VALUES(?,?,?,?,?)")
        ->execute([$uid, $action, json_encode($meta, JSON_UNESCAPED_UNICODE), $ip, $ua]);
  } catch (Throwable $e) {
    // jangan ganggu UX kalau gagal log
  }
}

?>
