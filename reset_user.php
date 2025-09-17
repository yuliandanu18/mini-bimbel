<?php
require 'config.php';
$email = $_GET['email'] ?? '';
$pass  = $_GET['pass']  ?? '';
if (!$email || !$pass) { die("pakai: reset_user.php?email=admin@bimbel.local&pass=123456"); }
$hash = password_hash($pass, PASSWORD_DEFAULT);
$st = $pdo->prepare("UPDATE users SET password=? WHERE email=?");
$st->execute([$hash, $email]);
echo $st->rowCount() ? "OK: reset {$email}" : "Email tidak ditemukan: {$email}";
