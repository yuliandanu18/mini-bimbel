<?php
require 'config.php'; require_login();
require_perm('dashboard.view');
require_perm('payroll.run');

if (!any_role(['kepala_keuangan','admin'])) { http_response_code(403); die('Forbidden'); }

$msg='';

// Handle calculate for a teacher for a date range
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $teacher_id = (int)($_POST['teacher_id'] ?? 0);
  $start = $_POST['start'] ?? date('Y-m-01');
  $end = $_POST['end'] ?? date('Y-m-t');

  // Fetch approved schedules for teacher between dates where teacher attendance exists (present/late)
  $stmt = $pdo->prepare("
    SELECT ts.*, 
      TIMESTAMPDIFF(MINUTE, ts.start_time, ts.end_time) AS minutes
    FROM teaching_schedules ts
    WHERE ts.teacher_id=? AND ts.status='approved' AND ts.date BETWEEN ? AND ?
  ");
  $stmt->execute([$teacher_id,$start,$end]);
  $rows = $stmt->fetchAll();

  $total_minutes = 0;
  $gross = 0;
  $rate_per_min = 10000; // Rp10.000 / menit (sesuai spesifikasi)

  foreach ($rows as $r) {
    // Check attendance of teacher
    $hadir = $pdo->prepare("SELECT COUNT(*) c FROM attendances WHERE schedule_id=? AND who_type='teacher' AND status in ('present','late')");
    $hadir->execute([$r['id']]);
    $c = $hadir->fetch()['c'];
    if ($c > 0) {
      $m = (int)$r['minutes'];
      $total_minutes += $m;
      $gross += $m * $rate_per_min;
    }
  }

  // Deductions quick scan by attendance lateness (flat Rp5.000 each)
  $late_stmt = $pdo->prepare("
    SELECT COUNT(*) c FROM attendances a 
    JOIN teaching_schedules ts ON ts.id=a.schedule_id
    WHERE a.who_type='teacher' AND a.status='late' AND ts.teacher_id=? AND ts.date BETWEEN ? AND ?
  ");
  $late_stmt->execute([$teacher_id,$start,$end]);
  $late_count = (int)$late_stmt->fetch()['c'];
  $deduction = $late_count * 5000;

  $net = max($gross - $deduction, 0);

  // Ensure wallet exists
  $pdo->prepare("INSERT IGNORE INTO wallets(user_id, balance_general, balance_teaching, points) VALUES(?,0,0,0)")->execute([$teacher_id]);
  // Credit teaching balance
  $before = $pdo->prepare("SELECT balance_teaching FROM wallets WHERE user_id=?");
  $before->execute([$teacher_id]);
  $before_bal = (int)$before->fetch()['balance_teaching'];

  $pdo->prepare("UPDATE wallets SET balance_teaching = balance_teaching + ? WHERE user_id=?")->execute([$net, $teacher_id]);
  $after_bal = $before_bal + $net;

  $pdo->prepare("INSERT INTO wallet_transactions(wallet_id, type, category, amount, before_balance, after_balance, notes) SELECT id,'credit','teaching_fee',?,?,?,?,? FROM wallets WHERE user_id=?")->execute([$net,$before_bal,$after_bal,"Payroll periode $start s/d $end",$teacher_id]);

  $msg = "Payroll dihitung. Menit: $total_minutes, Gross: Rp$gross, Potongan: Rp$deduction, Net (masuk Saldo Mengajar): Rp$net";
}

$teachers = $pdo->query("SELECT id,name FROM users WHERE role='guru' ORDER BY name")->fetchAll();
?>
<?php include 'partials/header.php'; ?>
<div class="bg-white p-4 rounded shadow">
  <h2 class="font-semibold mb-3">Payroll & Wallet (Saldo Mengajar)</h2>
  <?php if ($msg): ?><div class="mb-3 text-green-700 text-sm"><?=$msg?></div><?php endif; ?>
  <form method="post" class="grid md:grid-cols-4 gap-3 items-end">
    <div>
      <label class="block text-sm">Guru</label>
      <select name="teacher_id" class="w-full border rounded px-3 py-2">
        <?php foreach($teachers as $t): ?>
          <option value="<?=$t['id']?>"><?=htmlspecialchars($t['name'])?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="block text-sm">Periode Mulai</label>
      <input name="start" type="date" value="<?=date('Y-m-01')?>" class="w-full border rounded px-3 py-2" />
    </div>
    <div>
      <label class="block text-sm">Periode Akhir</label>
      <input name="end" type="date" value="<?=date('Y-m-t')?>" class="w-full border rounded px-3 py-2" />
    </div>
    <div>
      <button class="px-4 py-2 bg-blue-600 text-white rounded">Hitung & Kreditkan</button>
    </div>
  </form>
</div>
<?php include 'partials/footer.php'; ?>
