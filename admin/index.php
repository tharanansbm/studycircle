<?php
// OWNER: Member 6 (Admin and Reports)
// Admin dashboard with real numbers from the database.
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/report_queries.php';
require_admin();

$pending = count_of($pdo, "SELECT COUNT(*) FROM materials WHERE status='pending'");
$stats = [
    ['👤', 'Total Users',         count_of($pdo, 'SELECT COUNT(*) FROM users')],
    ['📘', 'Approved Materials',  count_of($pdo, "SELECT COUNT(*) FROM materials WHERE status='approved'")],
    ['⏳', 'Pending Approvals',   $pending],
    ['⬇', 'Total Downloads',     count_of($pdo, 'SELECT COALESCE(SUM(download_count),0) FROM materials')],
    ['💬', 'Forum Questions',     count_of($pdo, 'SELECT COUNT(*) FROM forum_questions')],
    ['⭐', 'Comments',            count_of($pdo, 'SELECT COUNT(*) FROM material_comments')],
    ['👥', 'Study Groups',        count_of($pdo, 'SELECT COUNT(*) FROM study_groups')],
    ['📅', 'Upcoming Sessions',   count_of($pdo, "SELECT COUNT(*) FROM study_sessions WHERE status='scheduled' AND session_date >= CURDATE()")],
];

function latest(PDO $pdo, $sql) { try { return $pdo->query($sql)->fetchAll(); } catch (PDOException $e) { return []; } }
$newUsers = latest($pdo, 'SELECT full_name, created_at FROM users ORDER BY id DESC LIMIT 5');
$newMaterials = latest($pdo, 'SELECT m.title, m.status, u.full_name FROM materials m JOIN users u ON u.id = m.uploader_id ORDER BY m.id DESC LIMIT 5');
$newQuestions = latest($pdo, 'SELECT q.title, u.full_name FROM forum_questions q JOIN users u ON u.id = q.user_id ORDER BY q.id DESC LIMIT 5');

page_start('Admin Dashboard', 'admin', 'dashboard');
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/reports.css">
<h1>Admin Dashboard</h1><p class="lead">Overview of StudyCircle activity.</p>
<?php if ($pending > 0): ?>
<div class="alert-pending"><span>⏳ <b><?= $pending ?></b> material<?= $pending === 1 ? ' is' : 's are' ?> waiting for approval.</span>
  <a href="materials.php?status=pending">Review now »</a></div>
<?php endif; ?>
<div class="stats eight"><?php foreach ($stats as [$ic, $label, $n]): ?>
  <div class="stat"><div class="ic"><?= $ic ?></div><b><?= number_format($n) ?></b><small><?= h($label) ?></small></div><?php endforeach; ?></div>

<div class="two">
  <div class="box minilist"><h2>Latest materials</h2>
    <?php foreach ($newMaterials as $r): ?><p>📄 <b><?= h($r['title']) ?></b> <span class="st st-<?= h($r['status']) ?>"><?= h($r['status']) ?></span><br><small>by <?= h($r['full_name']) ?></small></p><?php endforeach; ?>
    <?php if (!$newMaterials): ?><p class="lead">No materials yet.</p><?php endif; ?></div>
  <div class="box minilist"><h2>New users</h2>
    <?php foreach ($newUsers as $r): ?><p>🧑 <b><?= h($r['full_name']) ?></b><br><small><?= h($r['created_at']) ?></small></p><?php endforeach; ?></div>
</div>
<div class="box minilist"><h2>Latest forum questions</h2>
  <?php foreach ($newQuestions as $r): ?><p>💬 <b><?= h($r['title']) ?></b> <small>· <?= h($r['full_name']) ?></small></p><?php endforeach; ?>
  <?php if (!$newQuestions): ?><p class="lead">No questions yet.</p><?php endif; ?></div>
<div class="box quick"><h2>Quick links</h2>
  <a href="materials.php?status=pending">📄 Review pending materials</a><a href="users.php">👤 Manage users</a>
  <a href="subjects.php">🏷️ Manage subjects</a><a href="reports.php">📊 Open reports</a></div>
<?php page_end(); ?>
