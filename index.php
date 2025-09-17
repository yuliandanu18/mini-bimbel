<?php
require 'config.php';
if (is_logged_in()) { header('Location: dashboard.php'); exit; }
$err = $_GET['err'] ?? '';
?>
<?php include 'partials/header.php'; ?>
<div class="bg-white p-6 rounded shadow max-w-md mx-auto">
  <h2 class="text-xl font-semibold mb-4">Login</h2>
  <?php if ($err): ?><div class="mb-3 text-sm text-red-600"><?=htmlspecialchars($err)?></div><?php endif; ?>
  <form method="post" action="login.php" class="space-y-3">
    <input name="email" type="email" required placeholder="Email" class="w-full border rounded px-3 py-2" />
    <input name="password" type="password" required placeholder="Password" class="w-full border rounded px-3 py-2" />
    <button class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Masuk</button>
  </form>
  <p class="text-xs text-gray-500 mt-3">Akun demo dibuat via seed SQL.</p>
</div>
<?php include 'partials/footer.php'; ?>
