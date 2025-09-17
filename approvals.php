<?php
require 'config.php'; require_login();
require_perm('dashboard.view');
require_perm('schedule.approve');

if (!any_role(['kepala_keuangan','admin'])) { http_response_code(403); die('Forbidden'); }

if (isset($_GET['approve'])) {
  $id = (int)$_GET['approve'];
  $pdo->prepare("UPDATE teaching_schedules SET status='approved' WHERE id=? AND status='submitted'")->execute([$id]);
  header('Location: approvals.php'); exit;
}
if (isset($_GET['reject'])) {
  $id = (int)$_GET['reject'];
  $pdo->prepare("UPDATE teaching_schedules SET status='rejected' WHERE id=? AND status='submitted'")->execute([$id]);
  header('Location: approvals.php'); exit;
}

$rows = $pdo->query("SELECT ts.*, u.name as teacher_name FROM teaching_schedules ts LEFT JOIN users u ON u.id=ts.teacher_id WHERE ts.status='submitted' ORDER BY ts.date, ts.start_time")->fetchAll();
?>
<?php include 'partials/header.php'; ?>
<div class="bg-white p-4 rounded shadow">
  <h2 class="font-semibold mb-3">Approval Keuangan</h2>
  <div class="overflow-x-auto">
    <table class="min-w-full text-sm">
      <thead><tr class="bg-gray-100">
        <th class="p-2 text-left">Mapel</th><th class="p-2 text-left">Kelas</th><th class="p-2 text-left">Guru</th><th class="p-2">Tanggal</th><th class="p-2">Waktu</th><th class="p-2">Aksi</th>
      </tr></thead>
      <tbody>
        <?php foreach($rows as $r): ?>
        <tr class="border-b">
          <td class="p-2"><?=htmlspecialchars($r['subject'])?></td>
          <td class="p-2"><?=htmlspecialchars($r['class_name'])?></td>
          <td class="p-2"><?=htmlspecialchars($r['teacher_name'])?></td>
          <td class="p-2"><?=htmlspecialchars($r['date'])?></td>
          <td class="p-2"><?=htmlspecialchars(substr($r['start_time'],0,5))?>-<?=htmlspecialchars(substr($r['end_time'],0,5))?></td>
          <td class="p-2">
            <a class="px-2 py-1 bg-green-600 text-white rounded text-xs" href="?approve=<?=$r['id']?>">Setujui</a>
            <a class="px-2 py-1 bg-red-600 text-white rounded text-xs" href="?reject=<?=$r['id']?>">Tolak</a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include 'partials/footer.php'; ?>
