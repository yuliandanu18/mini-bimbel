<?php
require 'config.php'; require_login();
require_perm('dashboard.view');
require_perm('attendance.view');
// kalau type=teacher → butuh 'attendance.teacher'
if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (($_POST['type']??'')==='teacher') require_perm('attendance.teacher');
  else require_perm('attendance.student');
  log_action('attendance.create', $_POST);
}

if (!any_role(['walas','guru','admin'])) { http_response_code(403); die('Forbidden'); }

$msg='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $schedule_id = (int)($_POST['schedule_id'] ?? 0);
  $type = $_POST['type'] ?? 'teacher';
  $name = $_POST['name'] ?? '';
  $status = $_POST['status'] ?? 'present';

  if ($type==='teacher') {
    $pdo->prepare("INSERT INTO attendances(schedule_id, who_type, who_name, status) VALUES(?, 'teacher', ?, ?)")
        ->execute([$schedule_id, current_user()['name'], $status]);
    $msg = "Absensi guru tercatat.";
  } else {
    $pdo->prepare("INSERT INTO attendances(schedule_id, who_type, who_name, status) VALUES(?, 'student', ?, ?)")
        ->execute([$schedule_id, $name, $status]);
    $msg = "Absensi siswa tercatat.";
  }
}

$schedules = $pdo->query("SELECT id, subject, class_name, date, start_time, end_time FROM teaching_schedules WHERE status='approved' ORDER BY date DESC")->fetchAll();
$recent = $pdo->query("SELECT a.*, ts.subject, ts.class_name FROM attendances a JOIN teaching_schedules ts ON ts.id=a.schedule_id ORDER BY a.created_at DESC LIMIT 20")->fetchAll();
?>
<?php include 'partials/header.php'; ?>
<div class="grid md:grid-cols-2 gap-6">
  <div class="bg-white p-4 rounded shadow">
    <h2 class="font-semibold mb-3">Absensi</h2>
    <?php if ($msg): ?><div class="mb-2 text-green-600 text-sm"><?=$msg?></div><?php endif; ?>
    <form method="post" class="space-y-2">
      <label class="block text-sm">Pilih Jadwal</label>
      <select name="schedule_id" class="w-full border rounded px-3 py-2" required>
        <?php foreach($schedules as $s): ?>
          <option value="<?=$s['id']?>"><?=htmlspecialchars($s['date'].' • '.$s['subject'].' • '.$s['class_name'].' • '.substr($s['start_time'],0,5))?></option>
        <?php endforeach; ?>
      </select>
      <label class="block text-sm">Jenis</label>
      <select name="type" class="w-full border rounded px-3 py-2">
        <option value="teacher">Guru</option>
        <option value="student">Siswa</option>
      </select>
      <input name="name" placeholder="Nama siswa (kosongkan jika guru)" class="w-full border rounded px-3 py-2"/>
      <select name="status" class="w-full border rounded px-3 py-2">
        <option value="present">Hadir</option>
        <option value="late">Terlambat</option>
        <option value="absent">Absen</option>
      </select>
      <button class="px-4 py-2 bg-blue-600 text-white rounded">Simpan</button>
    </form>
  </div>
  <div class="bg-white p-4 rounded shadow">
    <h2 class="font-semibold mb-3">Riwayat Terbaru</h2>
    <div class="overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead><tr class="bg-gray-100"><th class="p-2">Waktu</th><th class="p-2">Jadwal</th><th class="p-2">Siapa</th><th class="p-2">Status</th></tr></thead>
        <tbody>
          <?php foreach($recent as $r): ?>
          <tr class="border-b">
            <td class="p-2"><?=htmlspecialchars($r['created_at'])?></td>
            <td class="p-2"><?=htmlspecialchars($r['subject'].' • '.$r['class_name'])?></td>
            <td class="p-2"><?=htmlspecialchars($r['who_type'].': '.$r['who_name'])?></td>
            <td class="p-2"><?=htmlspecialchars($r['status'])?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include 'partials/footer.php'; ?>
