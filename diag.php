<?php
require 'config.php';
echo "<pre>";
echo "DB OK. Current database: ";
echo $pdo->query("SELECT DATABASE()")->fetchColumn() . "\n\n";

$rows = $pdo->query("SELECT id, code, name, email, role, LEFT(password,20) as hash_prefix FROM users")->fetchAll();
if (!$rows) { echo "Tabel users kosong.\n"; exit; }

foreach ($rows as $r) {
  echo sprintf("%3d | %-8s | %-18s | %-25s | %-15s | %s...\n",
    $r['id'], $r['code'], $r['name'], $r['email'], $r['role'], $r['hash_prefix']);
}
echo "\nCoba login pakai salah satu email di atas (password akan kita reset di langkah 3).";
