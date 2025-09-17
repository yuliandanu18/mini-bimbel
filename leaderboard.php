<?php
require 'config.php'; require_login();

// Top 10 guru berdasarkan total_points (turun)
$rows = $pdo->query("
  SELECT u.id, u.name, COALESCE(tp.total_points,0) AS points
  FROM users u
  LEFT JOIN teacher_points tp ON tp.user_id = u.id
  WHERE u.role='guru'
  ORDER BY points DESC, u.name ASC
  LIMIT 10
")->fetchAll();

include 'partials/header.php';
?>
<div class="bg-white p-4 rounded shadow">
  <h2 class="font-semibold mb-3">Leaderboard Guru (Top 10 - Poin)</h2>
  <table class="min-w-full text-sm">
    <thead><tr class="bg-gray-100"><th class="p-2 text-left">#</th><th class="p-2 text-left">Guru</th><th class="p-2 text-center">Poin</th></tr></thead>
    <tbody>
      <?php $i=1; foreach($rows as $r): ?>
      <tr class="border-b">
        <td class="p-2"><?=$i++?></td>
        <td class="p-2"><?=htmlspecialchars($r['name'])?></td>
        <td class="p-2 text-center"><?= (int)$r['points'] ?></td>
      </tr>
      <?php endforeach; if (!$rows): ?>
      <tr><td colspan="3" class="p-4 text-center text-gray-500">Belum ada data poin guru.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php include 'partials/footer.php'; ?>
