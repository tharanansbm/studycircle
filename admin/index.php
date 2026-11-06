<?php
require_once __DIR__ . '/../includes/layout.php';
require_admin();
$totalUsers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
// TODO (Admin/Reports owner): replace the 0 values with real counts.
$stats = [['👤','Total Users',$totalUsers],['📘','Study Materials',0],['👥','Groups',0],['📅','Sessions',0]];
$recent = $pdo->query('SELECT full_name, created_at FROM users ORDER BY id DESC LIMIT 5')->fetchAll();
page_start('Admin Dashboard', 'admin', 'dashboard');
?>
<h1>Admin Dashboard</h1>
<div class="stats"><?php foreach ($stats as [$ic,$label,$n]): ?>
  <div class="stat"><div class="ic"><?= $ic ?></div><b><?= number_format($n) ?></b><small><?= h($label) ?></small></div><?php endforeach; ?></div>
<div class="box"><h2>Recent Activity</h2>
  <?php foreach ($recent as $r): ?><p>🧑 New user registered: <b><?= h($r['full_name']) ?></b> <small style="color:#5a6b82">· <?= h($r['created_at']) ?></small></p><?php endforeach; ?>
</div>
<?php page_end(); ?>
