<?php
require 'config.php';
require_login();

// Hanya admin / kepala_akademik / kepala_keuangan yang kelola
if (!any_role(['admin','kepala_akademik','kepala_keuangan'])) { http_response_code(403); die('Forbidden'); }

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $user_id = (int)($_POST['user_id'] ?? 0);
  $type    = $_POST['type'] ?? 'quality';
  $delta   = (int)($_POST['delta'] ?? 0);
  $reason  = trim($_POST['reason'] ?? '');

  if ($user_id && $delta !== 0) {
    // pastikan baris total ada
    $pdo->prepare("INSERT IGNORE INTO teacher_points(user_id,total_points) VALUES(?,0)")
        ->execute([$user_id]);

    // update total
    $pdo->prepare("UPDATE teacher_points SET total_points = total_points + ? WHERE user_id=?")
        ->execute([$delta, $user_id]);

    // log
    $pdo->prepare("INSERT INTO teacher_point_logs(user_id,type,delta,reason) VALUES(?,?,?,?)")
        ->execute([$user_id,$type,$delta,$reason]);

    $msg = "Poin guru diperbarui.";
    log_action('teacher_points.update', ['user_id'=>$user_id,'delta'=>$delta,'type'=>$type]);
  }
}

// daftar guru + total poin
$teachers = $pdo->query("
  SELECT u.id, u.name, COALESCE(tp.total_points,0) total_points
  FROM users u
  LEFT JOIN teacher_points tp ON tp.user_id=u.id
  WHERE u.role='guru'
  ORDER BY u.name
")->fetchAll();

// log terbaru
$logs = $pdo->query("
  SELECT l.*, u.name
  FROM teacher_point_logs l
  JOIN users u ON u.id=l.user_id
  ORDER BY l.id DESC
  LIMIT 20
")->fetchAll();

include 'partials/header.php';
?>
<div class="grid md:grid-cols-2 gap-6">
  <div class="bg-white p-4 rounded shadow">
    <h2 class="font-semibold mb-3">Kelola Poin Guru</h2>
    <?php if ($msg): ?><div class="mb-2 text-green-700 text-sm"><?=htmlspecialchars($msg)?></div><?php endif; ?>
    <form method="post" class="space-y-2">
      <label class="block text-sm">Guru</label>
      <select name="user_id" class="w-full border rounded px-3 py-2">
        <?php foreach($teachers as $t): ?>
          <option value="<?=$t['id']?>"><?=htmlspecialchars($t['name'])?> — <?=$t['total_points']?> pts</option>
        <?php endforeach; ?>
      </select>
      <div class="grid grid-cols-2 gap-2">
        <select name="type" class="w-full border rounded px-3 py-2">
          <option value="quality">Quality</option>
          <option value="activity">Activity</option>
          <option value="contribution">Contribution</option>
          <option value="penalty">Penalty</option>
          <option value="other">Other</option>
        </select>
        <input type="number" name="delta" value="10" class="w-full border rounded px-3 py-2" />
      </div>
      <input name="reason" placeholder="Alasan (opsional)" class="w-full border rounded px-3 py-2" />
      <button class="px-4 py-2 bg-blue-600 text-white rounded">Simpan</button>
    </form>
  </div>

  <div class="bg-white p-4 rounded shadow">
    <h2 class="font-semibold mb-3">Riwayat Poin (Terbaru)</h2>
    <div class="overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead><tr class="bg-gray-100">
          <th class="p-2 text-left">Waktu</th><th class="p-2 text-left">Guru</th>
          <th class="p-2 text-left">Tipe</th><th class="p-2 text-center">Δ</th><th class="p-2 text-left">Alasan</th>
        </tr></thead>
        <tbody>
          <?php foreach($logs as $r): ?>
            <tr class="border-b">
              <td class="p-2"><?=$r['created_at']?></td>
              <td class="p-2"><?=htmlspecialchars($r['name'])?></td>
              <td class="p-2"><?=htmlspecialchars($r['type'])?></td>
              <td class="p-2 text-center"><?=($r['delta']>0?'+':'').$r['delta']?></td>
              <td class="p-2"><?=htmlspecialchars($r['reason'])?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include 'partials/footer.php'; ?>
