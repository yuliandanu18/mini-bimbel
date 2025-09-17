<?php
require 'config.php'; require_login();
require_perm('dashboard.view');
$role = current_user()['role'];
// ringkas statistik
$totalSchedules = $pdo->query("SELECT COUNT(*) c FROM teaching_schedules")->fetch()['c'] ?? 0;
$totalApproved = $pdo->query("SELECT COUNT(*) c FROM teaching_schedules WHERE status='approved'")->fetch()['c'] ?? 0;
$totalStudents = $pdo->query("SELECT COUNT(*) c FROM students")->fetch()['c'] ?? 0;
$totalTeachers = $pdo->query("SELECT COUNT(*) c FROM users WHERE role='guru'")->fetch()['c'] ?? 0;
?>
<?php include 'partials/header.php'; ?>
<div class="grid md:grid-cols-4 gap-4">
  <div class="bg-white p-4 rounded shadow">
    <div class="text-sm text-gray-500">Total Jadwal</div>
    <div class="text-2xl font-bold"><?= $totalSchedules ?></div>
  </div>
  <div class="bg-white p-4 rounded shadow">
    <div class="text-sm text-gray-500">Approved</div>
    <div class="text-2xl font-bold"><?= $totalApproved ?></div>
  </div>
  <div class="bg-white p-4 rounded shadow">
    <div class="text-sm text-gray-500">Siswa</div>
    <div class="text-2xl font-bold"><?= $totalStudents ?></div>
  </div>
  <div class="bg-white p-4 rounded shadow">
    <div class="text-sm text-gray-500">Guru</div>
    <div class="text-2xl font-bold"><?= $totalTeachers ?></div>
  </div>
</div>
<?php include 'partials/footer.php'; ?>
