<?php
require 'config.php';
require_login();
require_perm('wallet.self');

$uid = current_user()['id'];
$msg = '';

$pdo->prepare("INSERT IGNORE INTO wallets(user_id,balance_general,balance_teaching,points) VALUES(?,0,0,0)")
    ->execute([$uid]);

if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (isset($_POST['topup'])) {
    $amt = max(0, (int)$_POST['amount']);
    if ($amt>0) {
      $q = $pdo->prepare("SELECT id,balance_general FROM wallets WHERE user_id=?");
      $q->execute([$uid]); $w=$q->fetch();
      $pdo->prepare("UPDATE wallets SET balance_general=balance_general+? WHERE user_id=?")->execute([$amt,$uid]);
      $pdo->prepare("INSERT INTO wallet_transactions(wallet_id,type,category,amount,before_balance,after_balance,notes)
        VALUES(?,?,?,?,?,?,?)")->execute([$w['id'],'credit','topup',$amt,$w['balance_general'],$w['balance_general']+$amt,'Top up manual']);
      $msg = 'Top up berhasil.';
    }
  }
}

$w = $pdo->prepare("SELECT balance_general,balance_teaching FROM wallets WHERE user_id=?");
$w->execute([$uid]); $bal=$w->fetch();

// riwayat terpisah
$tx_general = $pdo->prepare("
  SELECT * FROM wallet_transactions wt JOIN wallets w ON w.id=wt.wallet_id
  WHERE w.user_id=? AND wt.category IN ('topup','withdraw','withdraw_fee')
  ORDER BY wt.id DESC LIMIT 20
"); $tx_general->execute([$uid]);

$tx_teaching = $pdo->prepare("
  SELECT * FROM wallet_transactions wt JOIN wallets w ON w.id=wt.wallet_id
  WHERE w.user_id=? AND wt.category IN ('teaching_fee')
  ORDER BY wt.id DESC LIMIT 20
"); $tx_teaching->execute([$uid]);

include 'partials/header.php'; ?>
<div class="grid md:grid-cols-3 gap-6">
  <div class="bg-white p-4 rounded shadow">
    <?php if ($msg): ?><div class="mb-2 text-green-600 text-sm"><?=$msg?></div><?php endif; ?>
    <div class="text-sm text-gray-500">Saldo Umum</div>
    <div class="text-2xl font-bold mb-3">Rp<?=number_format((int)$bal['balance_general'],0,',','.')?></div>
    <div class="text-sm text-gray-500">Saldo Mengajar</div>
    <div class="text-2xl font-bold mb-3">Rp<?=number_format((int)$bal['balance_teaching'],0,',','.')?></div>
    <form method="post" class="space-y-2 border-t pt-3 mt-3">
      <div class="text-sm font-semibold">Top Up Saldo Umum</div>
      <input type="number" name="amount" placeholder="Nominal" class="w-full border rounded px-3 py-2" />
      <button name="topup" class="px-4 py-2 bg-blue-600 text-white rounded">Top Up</button>
    </form>
  </div>

  <div class="bg-white p-4 rounded shadow md:col-span-2">
    <h2 class="font-semibold mb-2">Transaksi Saldo Umum</h2>
    <div class="overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead><tr class="bg-gray-100"><th class="p-2">Waktu</th><th class="p-2">Jenis</th><th class="p-2">Kategori</th><th class="p-2 text-right">Nominal</th><th class="p-2">Catatan</th></tr></thead>
        <tbody>
          <?php foreach($tx_general as $r): ?>
            <tr class="border-b">
              <td class="p-2"><?=$r['created_at']?></td>
              <td class="p-2"><?=$r['type']?></td>
              <td class="p-2"><?=$r['category']?></td>
              <td class="p-2 text-right">Rp<?=number_format((int)$r['amount'],0,',','.')?></td>
              <td class="p-2"><?=$r['notes']?></td>
            </tr>
          <?php endforeach; if ($tx_general->rowCount()===0): ?>
            <tr><td colspan="5" class="p-2 text-center text-gray-500">Belum ada transaksi saldo umum.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <h2 class="font-semibold mt-6 mb-2">Transaksi Saldo Mengajar</h2>
    <div class="overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead><tr class="bg-gray-100"><th class="p-2">Waktu</th><th class="p-2">Jenis</th><th class="p-2">Kategori</th><th class="p-2 text-right">Nominal</th><th class="p-2">Catatan</th></tr></thead>
        <tbody>
          <?php foreach($tx_teaching as $r): ?>
            <tr class="border-b">
              <td class="p-2"><?=$r['created_at']?></td>
              <td class="p-2"><?=$r['type']?></td>
              <td class="p-2"><?=$r['category']?></td>
              <td class="p-2 text-right">Rp<?=number_format((int)$r['amount'],0,',','.')?></td>
              <td class="p-2"><?=$r['notes']?></td>
            </tr>
          <?php endforeach; if ($tx_teaching->rowCount()===0): ?>
            <tr><td colspan="5" class="p-2 text-center text-gray-500">Belum ada transaksi saldo mengajar.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include 'partials/footer.php'; ?>
