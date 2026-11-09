<?php
// OWNER: Member 6 (Admin and Reports) - the student dashboard shows each student's own numbers.
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/report_queries.php';
require_login();

$uid = (int)current_user_id();
function mine(PDO $pdo, $sql, $uid) {
    try { $q = $pdo->prepare($sql); $q->execute([$uid]); return (int)$q->fetchColumn(); }
    catch (PDOException $e) { return 0; }
}
$stats = [
    ['📘', 'My Uploads',        mine($pdo, 'SELECT COUNT(*) FROM materials WHERE uploader_id = ?', $uid)],
    ['👥', 'Groups Joined',     mine($pdo, 'SELECT COUNT(*) FROM group_members WHERE user_id = ?', $uid)],
    ['📅', 'Upcoming Sessions', mine($pdo, "SELECT COUNT(*) FROM study_sessions ss JOIN group_members gm ON gm.group_id = ss.group_id
                                            WHERE gm.user_id = ? AND ss.status = 'scheduled' AND ss.session_date >= CURDATE()", $uid)],
    ['💬', 'Forum Posts',       0],
];
// forum posts = my questions + my answers (two placeholders, so it is run separately)
try {
    $q = $pdo->prepare('SELECT (SELECT COUNT(*) FROM forum_questions WHERE user_id = ?) + (SELECT COUNT(*) FROM forum_answers WHERE user_id = ?)');
    $q->execute([$uid, $uid]);
    $stats[3][2] = (int)$q->fetchColumn();
} catch (PDOException $e) { $stats[3][2] = 0; }

$recent = [];
try {
    $q = $pdo->prepare('SELECT title, status, created_at FROM materials WHERE uploader_id = ? ORDER BY created_at DESC LIMIT 5');
    $q->execute([$uid]);
    $recent = $q->fetchAll();
} catch (PDOException $e) { $recent = []; }

page_start('Dashboard', 'student', 'dashboard');
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/reports.css">
<div class="welcome"><h1>Welcome back,<br><?= h($_SESSION['full_name']) ?>!</h1><p class="lead">Keep learning. Keep growing with NSBM StudyCircle.</p></div>
<div class="stats"><?php foreach ($stats as [$ic, $label, $n]): ?>
  <div class="stat"><div class="ic"><?= $ic ?></div><b><?= (int)$n ?></b><small><?= h($label) ?></small></div><?php endforeach; ?></div>
<div class="two">
  <div class="box minilist"><h2>My recent uploads</h2>
    <?php foreach ($recent as $r): ?><p>📄 <b><?= h($r['title']) ?></b> <span class="st st-<?= h($r['status']) ?>"><?= h($r['status']) ?></span><br><small><?= h(substr($r['created_at'], 0, 10)) ?></small></p><?php endforeach; ?>
    <?php if (!$recent): ?><p class="lead">Nothing yet. Upload your first material from <a href="uploads.php">My Uploads</a>.</p><?php endif; ?></div>
  <div class="box quick"><h2>Quick Access</h2>
    <a href="materials.php">📄 Study Materials</a><a href="forum.php">💬 Discussion Forum</a>
    <a href="groups.php">👥 Study Groups</a><a href="sessions.php">📅 Study Sessions</a></div>
</div>
<?php page_end(); ?>
