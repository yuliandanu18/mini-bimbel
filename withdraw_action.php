<?php
require 'config.php'; 
require_login(); 
require_perm('wallet.withdraw.approve');

$id = (int)($_GET['approve'] ?? $_GET['reject'] ?? 0);
$act = isset($_GET['approve']) ? 'approve' : (isset($_GET['reject']) ? 'reject' : '');

$w = $pdo->prepare("SELECT * FROM withdrawals WHERE id=? AND status='pending'");
$w->execute([$id]); 
$req = $w->fetch();

if (!$req) { header('Location: payroll.php'); exit; }

if ($act === 'approve') {
  $uid = $req['user_id'];
  $amt = (int)$req['amount']; 
  $fee = (int)$req['fee'];

  $pdo->prepare("INSERT IGNORE INTO wallets(user_id) VALUES(?)")->execute([$uid]);
  $sel = $pdo->prepare("SELECT id, balance_general FROM wallets WHERE user_id=?");
  $sel->execute([$uid]); 
  $wl = $sel->fetch();

 if ($wl['balance_general'] < ($amt + $fee)) {
  $pdo->prepare("UPDATE withdrawals SET status='rejected', note='Saldo umum tidak cukup' WHERE id=?")->execute([$id]);


    $pdo->prepare("INSERT INTO wallet_transactions(wallet_id,type,category,amount,before_balance,after_balance,notes)
      VALUES(?,?,?,?,?,?,?)")->execute([$wl['id'],'debit','withdraw',$amt,$before,$after,'Approved withdraw']);
    
    if ($fee>0) {
      $pdo->prepare("INSERT INTO wallet_transactions(wallet_id,type,category,amount,before_balance,after_balance,notes)
        VALUES(?,?,?,?,?,?,?)")->execute([$wl['id'],'debit','withdraw_fee',$fee,$after,$after,'Fee']);
    }

    $pdo->prepare("UPDATE withdrawals SET status='approved' WHERE id=?")->execute([$id]);
    log_action('withdraw.approve', ['id'=>$id,'amount'=>$amt]);
  } else {
    $pdo->prepare("UPDATE withdrawals SET status='rejected', note='Saldo tidak cukup' WHERE id=?")->execute([$id]);
    log_action('withdraw.reject', ['id'=>$id,'reason'=>'saldo tidak cukup']);
  }
} else {
  $pdo->prepare("UPDATE withdrawals SET status='rejected' WHERE id=?")->execute([$id]);
  log_action('withdraw.reject', ['id'=>$id]);
}

header('Location: payroll.php');
