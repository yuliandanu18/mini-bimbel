<?php /* partials/header.php */ ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Bimbel Jet Mini</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-900">
  <div class="max-w-6xl mx-auto p-4">
    <div class="flex items-center justify-between mb-6">
      <h1 class="text-2xl font-bold">Bimbel Jet Mini</h1>
      <div>
        <?php if (is_logged_in()): ?>
          <span class="mr-3 text-sm">Halo, <strong><?=htmlspecialchars(current_user()['name'])?></strong> (<?=htmlspecialchars(current_user()['role'])?>)</span>
          <a href="logout.php" class="px-3 py-1 bg-gray-200 rounded hover:bg-gray-300 text-sm">Logout</a>
        <?php endif; ?>
      </div>
    </div>
    <?php if (is_logged_in()): ?>
      <nav class="mb-4 flex flex-wrap gap-2">
        <a class="px-3 py-1 bg-white rounded shadow hover:bg-gray-100 text-sm" href="dashboard.php">Dashboard</a>
        <a class="px-3 py-1 bg-white rounded shadow hover:bg-gray-100 text-sm" href="schedules.php">Jadwal</a>
        <?php if (any_role(['kepala_keuangan'])): ?>
          <a class="px-3 py-1 bg-white rounded shadow hover:bg-gray-100 text-sm" href="approvals.php">Approval</a>
        <?php endif; ?>
        <?php if (any_role(['walas','guru'])): ?>
          <a class="px-3 py-1 bg-white rounded shadow hover:bg-gray-100 text-sm" href="attendance.php">Absensi</a>
        <?php endif; ?>
        <?php if (any_role(['kepala_keuangan'])): ?>
          <a class="px-3 py-1 bg-white rounded shadow hover:bg-gray-100 text-sm" href="payroll.php">Payroll & Wallet</a>
        <?php endif; ?>
        <a class="px-3 py-1 bg-white rounded shadow hover:bg-gray-100 text-sm" href="leaderboard.php">Leaderboard</a>
      </nav>
      
    <?php endif; ?>
<?php if (can('wallet.self')): ?>
  <a class="px-3 py-1 bg-white rounded shadow hover:bg-gray-100 text-sm" href="wallet.php">Wallet Saya</a>
<?php endif; ?>
