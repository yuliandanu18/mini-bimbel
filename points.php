<?php
require 'config.php'; 
require_login(); 
require_perm('points.view');

$msg = '';

if ($_SERVER['REQUEST_METHOD']==='POST') {
  require_perm('points.manage');

  $student_id = (int)($_POST['student_id'] ?? 0);
  $type = $_POST['type'] ?? 'reward';
  $delta = (int)($_POST['delta'] ?? 0);
  $reason = trim($_POST['reason'] ?? '');

  if ($student_id && $delta !== 0) {
    $pdo->prepare("INSERT IGNORE INTO student_wallets(student_id,points) VALUES(?,0)")->execute([$student_id]);
    $sign = ($type==='reward') ? 1 : -1;

    $pdo->prepare("UPDATE student_wallets SET points=points+? WHERE student_id=?")->execute([$sign*$delta,$student_id]);

    $pdo->prepare("INSERT INTO student_point_logs(student_id,type,delta,reason) VALUES(?,?,?,?)")
        ->execute([$student_id,$type,$sign*$delta,$reason]);

    $msg = "Poin berhasil diperbarui.";
    log_action('points.update',['student_id'=>$student_id,'delta'=>$sign*$delta,'reason'=>$reason]);
  }
}

$students = $pdo->query("SELECT s.id, s.name, s.class_name,
  COALESCE(sw.points,0) pts
  FROM students s LEFT JOIN student_wallets sw ON sw.student_id=s.id
  ORDER BY s.name")->fetchAll();

$logs = $pdo->query("SELECT l.*, s.name FROM student_point_logs l
  JOIN students s ON s.id=l.student_id
  ORDER BY l.id DESC LIMIT 20")->fetchAll();

include 'partials/header.php'; ?>
<div class="grid md:grid-cols-2 gap-6">
  <div class="bg-white p-4 rounded shadow">
    <h2 class="font-semibold mb-3">Kelola Poin</h2>
    <?php if ($msg): ?><div class="mb-2 text-green-600 text-sm"><?=$msg?></div><?php endif; ?>
    <form method="post" class="space-y-2">
      <select name="student_id" class="border rounded px-3 py-2 w-full">
        <?php foreach($students as $s): ?>
          <option value="<?=$s['id']?>"><?=$s['name']?> (<?=$s['class_name']?>) — <?=$s['pts']?> pts</option>
        <?php endforeach; ?>
      </select>
      <div class="flex gap-2">
        <select name="type" class="border rounded px-3 py-2">
          <option value="reward">Reward (+)</option>
          <option value="punishment">Punishment (−)</option>
        </select>
        <input type="number" name="delta" value="10" class="border rounded px-3 py-2"/>
      </div>
      <input name="reason" placeholder="Alasan" class="border rounded px-3 py-2 w-full"/>
      <button class="px-4 py-2 bg-blue-600 text-white rounded">Simpan</button>
    </form>
  </div>

  <div class="bg-white p-4 rounded shadow">
    <h2 class="font-semibold mb-3">Riwayat Terbaru</h2>
    <table class="min-w-full text-sm">
      <thead><tr><th class="p-2">Waktu</th><th class="p-2">Siswa</th><th class="p-2">Δ</th><th class="p-2">Alasan</th></tr></thead>
      <tbody>
        <?php foreach($logs as $r): ?>
          <tr class="border-b">
            <td class="p-2"><?=$r['created_at']?></td>
            <td class="p-2"><?=$r['name']?></td>
            <td class="p-2 text-center"><?=($r['delta']>0?'+':'').$r['delta']?></td>
            <td class="p-2"><?=$r['reason']?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include 'partials/footer.php'; ?>
