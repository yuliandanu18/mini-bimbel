<?php
require 'config.php';

function say($label, $ok, $extra='') {
  $badge = $ok ? "[PASS]" : "[FAIL]";
  echo "<div style='font-family:ui-sans-serif; margin:6px 0'><b>{$badge}</b> {$label} ".($extra ? " — <small>{$extra}</small>" : "")."</div>";
  if (!$ok) { exit; }
}

echo "<h2>Smoke Test – Mini Bimbel</h2>";

// 1) DB & tabel
try { $db = $pdo->query("SELECT DATABASE()")->fetchColumn(); } catch (Throwable $e) { $db = null; }
say("Koneksi DB", !!$db, "DB=".$db);

$tables = ['users','teaching_schedules','attendances','wallets','wallet_transactions','withdrawals','teacher_points','teacher_point_logs'];
$miss = [];
foreach ($tables as $t) {
  try { $pdo->query("SELECT 1 FROM $t LIMIT 1"); } catch(Throwable $e){ $miss[]=$t; }
}
say("Tabel wajib ada", count($miss)===0, $miss?("Missing: ".implode(',',$miss)):"OK");

// 2) Ambil guru demo
$guru = $pdo->query("SELECT id,name,email FROM users WHERE role='guru' ORDER BY id LIMIT 1")->fetch();
say("Ambil sample guru", !!$guru, $guru?("{$guru['name']} ({$guru['email']})"):"no guru");

// 3) Buat jadwal draft
$start = date('Y-m-d', strtotime('+1 day'));
$ins = $pdo->prepare("INSERT INTO teaching_schedules(subject,class_name,room,teacher_id,date,start_time,end_time,hourly_fee,status)
VALUES('SMOKE-Math','SMP 8','A101',?,?, '16:00:00','17:30:00',10000,'draft')");
$ins->execute([$guru['id'], $start]);
$schId = $pdo->lastInsertId();
say("Buat jadwal draft", $schId>0, "id=$schId");

// 4) Ajukan
$pdo->prepare("UPDATE teaching_schedules SET status='submitted' WHERE id=?")->execute([$schId]);
$st = $pdo->query("SELECT status FROM teaching_schedules WHERE id=$schId")->fetchColumn();
say("Ajukan jadwal", $st==='submitted', "status=$st");

// 5) Approve (tanpa bentrok)
$pdo->prepare("UPDATE teaching_schedules SET status='approved' WHERE id=?")->execute([$schId]);
$st = $pdo->query("SELECT status FROM teaching_schedules WHERE id=$schId")->fetchColumn();
say("Approve jadwal", $st==='approved', "status=$st");

// 6) Absensi guru present
$pdo->prepare("INSERT INTO attendances(schedule_id, who_type, who_id, who_name, status) VALUES(?, 'teacher', ?, ?, 'present')")
    ->execute([$schId, $guru['id'], $guru['name']]);
$ac = $pdo->query("SELECT COUNT(*) FROM attendances WHERE schedule_id=$schId AND who_type='teacher'")->fetchColumn();
say("Absensi guru", $ac>0, "count=$ac");

// 7) Payroll – hitung & kredit saldo mengajar
// durasi 90 menit → 90 * 10000 = 900.000
$gross = 90 * 10000; $pot = 0; $net = max($gross - $pot, 0);
// siapkan wallet
$pdo->prepare("INSERT IGNORE INTO wallets(user_id,balance_general,balance_teaching,points) VALUES(?,0,0,0)")->execute([$guru['id']]);
// ambil before
$w = $pdo->prepare("SELECT id,balance_teaching FROM wallets WHERE user_id=?");
$w->execute([$guru['id']]); $wrow = $w->fetch();
$before = (int)$wrow['balance_teaching'];
$after  = $before + $net;
// kredit
$pdo->prepare("UPDATE wallets SET balance_teaching=? WHERE user_id=?")->execute([$after,$guru['id']]);
$pdo->prepare("INSERT INTO wallet_transactions(wallet_id,type,category,amount,before_balance,after_balance,notes)
VALUES(?,?,?,?,?,?,?)")->execute([$wrow['id'],'credit','teaching_fee',$net,$before,$after,'SMOKE payroll']);
$now = $pdo->prepare("SELECT balance_teaching FROM wallets WHERE user_id=?");
$now->execute([$guru['id']]); $curr = (int)$now->fetchColumn();
say("Payroll → Saldo Mengajar kredit", $curr===$after, "after=$curr expected=$after");

// 8) Top up saldo umum 50k
$w2 = $pdo->prepare("SELECT id,balance_general FROM wallets WHERE user_id=?");
$w2->execute([$guru['id']]); $wrow2 = $w2->fetch();
$beforeG = (int)$wrow2['balance_general']; $add = 50000; $afterG = $beforeG + $add;
$pdo->prepare("UPDATE wallets SET balance_general=? WHERE user_id=?")->execute([$afterG,$guru['id']]);
$pdo->prepare("INSERT INTO wallet_transactions(wallet_id,type,category,amount,before_balance,after_balance,notes)
VALUES(?,?,?,?,?,?,?)")->execute([$wrow2['id'],'credit','topup',$add,$beforeG,$afterG,'SMOKE topup']);
$currG = (int)$pdo->query("SELECT balance_general FROM wallets WHERE user_id={$guru['id']}")->fetchColumn();
say("Top up → Saldo Umum", $currG===$afterG, "after=$currG expected=$afterG");

// 9) Withdraw 20k + fee 5k → approve
$pdo->prepare("INSERT INTO withdrawals(user_id,amount,fee,status,note) VALUES(?,?,?,?,?)")
    ->execute([$guru['id'],20000,5000,'pending','SMOKE withdraw']);
$wdId = $pdo->lastInsertId();
$w3 = $pdo->prepare("SELECT id,balance_general FROM wallets WHERE user_id=?");
$w3->execute([$guru['id']]); $wrow3=$w3->fetch();
if ($wrow3['balance_general'] >= 25000) {
  $b = (int)$wrow3['balance_general']; $a = $b - 25000;
  $pdo->prepare("UPDATE wallets SET balance_general=? WHERE user_id=?")->execute([$a,$guru['id']]);
  $pdo->prepare("INSERT INTO wallet_transactions(wallet_id,type,category,amount,before_balance,after_balance,notes)
  VALUES(?,?,?,?,?,?,?)")->execute([$wrow3['id'],'debit','withdraw',20000,$b,$b-20000,'SMOKE approve withdraw']);
  $pdo->prepare("INSERT INTO wallet_transactions(wallet_id,type,category,amount,before_balance,after_balance,notes)
  VALUES(?,?,?,?,?,?,?)")->execute([$wrow3['id'],'debit','withdraw_fee',5000,$b-20000,$a,'SMOKE fee']);
  $pdo->prepare("UPDATE withdrawals SET status='approved' WHERE id=?")->execute([$wdId]);
  $newG = (int)$pdo->query("SELECT balance_general FROM wallets WHERE user_id={$guru['id']}")->fetchColumn();
  say("Approve withdraw (Saldo Umum berkurang)", $newG===$a, "after=$newG expected=$a");
} else {
  $pdo->prepare("UPDATE withdrawals SET status='rejected', note='Saldo tidak cukup' WHERE id=?")->execute([$wdId]);
  say("Withdraw otomatis ditolak (saldo umum kurang)", true);
}

// 10) Poin guru + leaderboard
$pdo->prepare("INSERT IGNORE INTO teacher_points(user_id,total_points) VALUES(?,0)")->execute([$guru['id']]);
$pdo->prepare("UPDATE teacher_points SET total_points=total_points+? WHERE user_id=?")->execute([25,$guru['id']]);
$top = $pdo->query("SELECT user_id,total_points FROM teacher_points ORDER BY total_points DESC LIMIT 1")->fetch();
say("Tambah poin guru & leaderboard", $top && (int)$top['total_points']>=25, "top_points={$top['total_points']}");

echo "<hr><div>Semua pengujian smoke selesai.</div>";
