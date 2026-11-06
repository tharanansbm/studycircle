<?php
require_once __DIR__ . '/../includes/layout.php';
require_login();
// TODO (owners): replace the 0 values with real counts from your tables.
$stats = [['📘','Study Materials',0],['👥','Groups Joined',0],['📅','Upcoming Sessions',0],['💬','Forum Posts',0]];
page_start('Dashboard', 'student', 'dashboard');
?>
<div class="welcome"><h1>Welcome back,<br><?= h($_SESSION['full_name']) ?>!</h1><p class="lead">Keep learning. Keep growing with NSBM StudyCircle.</p></div>
<div class="stats"><?php foreach ($stats as [$ic,$label,$n]): ?>
  <div class="stat"><div class="ic"><?= $ic ?></div><b><?= (int)$n ?></b><small><?= h($label) ?></small></div><?php endforeach; ?></div>
<div class="two">
  <div class="box"><h2>Recent Activity</h2><p class="lead">Nothing yet. Your uploads, groups and forum posts will show up here.</p></div>
  <div class="box quick"><h2>Quick Access</h2>
    <a href="materials.php">📄 Study Materials</a><a href="forum.php">💬 Discussion Forum</a>
    <a href="groups.php">👥 Study Groups</a><a href="sessions.php">📅 Study Sessions</a></div>
</div>
<?php page_end(); ?>
