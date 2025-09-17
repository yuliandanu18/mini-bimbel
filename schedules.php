<?php
require 'config.php'; require_login();
require_perm('dashboard.view');
if (!any_role(['kepala_akademik','admin'])) {
  // still allow viewing for others
  require_perm('schedule.view');
// saat membuat draft:
if ($_SERVER['REQUEST_METHOD']==='POST') require_perm('schedule.create');

}

$msg = '';
if ($_SERVER['REQUEST_METHOD']==='POST' && any_role(['kepala_akademik','admin'])) {
  $subject = $_POST['subject'] ?? '';
  $class_name = $_POST['class_name'] ?? '';
  $teacher_id = $_POST['teacher_id'] ?? '';
  $date = $_POST['date'] ?? '';
  $start = $_POST['start'] ?? '';
  $end = $_POST['end'] ?? '';
  $hourly_fee = $_POST['hourly_fee'] ?? 0;
  if ($subject && $class_name && $teacher_id && $date && $start && $end) {
    $stmt = $pdo->prepare("INSERT INTO teaching_schedules(subject,class_name,teacher_id,date,start_time,end_time,hourly_fee,status) VALUES(?,?,?,?,?,?,?, 'draft')");
    $stmt->execute([$subject,$class_name,$teacher_id,$date,$start,$end,$hourly_fee]);
    $msg = "Jadwal dibuat (draft).";
  }
}

$teachers = $pdo->query("SELECT id,name FROM users WHERE role='guru' ORDER BY name")->fetchAll();
$rows = $pdo->query("SELECT ts.*, u.name as teacher_name FROM teaching_schedules ts LEFT JOIN users u ON u.id=ts.teacher_id ORDER BY ts.created_at DESC")->fetchAll();
?>
<?php include 'partials/header.php'; ?>
<div class="grid md:grid-cols-2 gap-6">
  <div class="bg-white p-4 rounded shadow">
    <h2 class="font-semibold mb-3">Buat Jadwal (Draft)</h2>
    <?php if ($msg): ?><div class="mb-2 text-green-600 text-sm"><?=$msg?></div><?php endif; ?>
    <?php if (any_role(['kepala_akademik','admin'])): ?>
    <form method="post" class="space-y-2">
      <input name="subject" required placeholder="Mata Pelajaran" class="w-full border rounded px-3 py-2"/>
      <input name="class_name" required placeholder="Kelas/Rombel" class="w-full border rounded px-3 py-2"/>
      <label class="block text-sm">Guru</label>
      <select name="teacher_id" class="w-full border rounded px-3 py-2">
        <?php foreach($teachers as $t): ?>
          <option value="<?=$t['id']?>"><?=htmlspecialchars($t['name'])?></option>
        <?php endforeach; ?>
      </select>
      <div class="grid grid-cols-2 gap-2">
        <input name="date" type="date" required class="border rounded px-3 py-2"/>
        <input name="hourly_fee" type="number" step="0.01" placeholder="Fee per jam (opsional)" class="border rounded px-3 py-2"/>
      </div>
      <div class="grid grid-cols-2 gap-2">
        <input name="start" type="time" required class="border rounded px-3 py-2"/>
        <input name="end" type="time" required class="border rounded px-3 py-2"/>
      </div>
      <button class="px-4 py-2 bg-blue-600 text-white rounded">Simpan Draft</button>
    </form>
    <?php else: ?>
      <p class="text-sm text-gray-500">Hanya Kepala Akademik/Admin yang dapat membuat jadwal.</p>
    <?php endif; ?>
  </div>
  <div class="bg-white p-4 rounded shadow">
    <h2 class="font-semibold mb-3">Daftar Jadwal</h2>
    <div class="overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead><tr class="bg-gray-100">
          <th class="p-2 text-left">Mata Pelajaran</th><th class="p-2 text-left">Kelas</th>
          <th class="p-2 text-left">Guru</th><th class="p-2 text-left">Tanggal</th>
          <th class="p-2 text-left">Waktu</th><th class="p-2 text-left">Status</th>
          <th class="p-2">Aksi</th>
        </tr></thead>
        <tbody>
          <?php foreach($rows as $r): ?>
          <tr class="border-b">
            <td class="p-2"><?=htmlspecialchars($r['subject'])?></td>
            <td class="p-2"><?=htmlspecialchars($r['class_name'])?></td>
            <td class="p-2"><?=htmlspecialchars($r['teacher_name']??'-')?></td>
            <td class="p-2"><?=htmlspecialchars($r['date'])?></td>
            <td class="p-2"><?=htmlspecialchars(substr($r['start_time'],0,5))?>-<?=htmlspecialchars(substr($r['end_time'],0,5))?></td>
            <td class="p-2"><span class="px-2 py-0.5 rounded bg-gray-100"><?=htmlspecialchars($r['status'])?></span></td>
            <td class="p-2 text-center">
              <?php if (any_role(['kepala_akademik','admin']) && $r['status']==='draft'): ?>
                <a class="text-blue-600 underline" href="submit_schedule.php?id=<?=$r['id']?>">Ajukan</a>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include 'partials/footer.php'; ?>
