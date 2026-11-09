<?php
// OWNER: Member 3 (Notes: Browse, Download and Approve)
// Student page: details of one material + download button.
// The ratings and comments block is added by Member 5 (includes/feedback.php), if that file exists.
require_once __DIR__ . '/../includes/layout.php';
require_login();

if (!function_exists('mat_size')) {
    function mat_size($b) { $b = (int)$b; return $b >= 1048576 ? round($b / 1048576, 1) . ' MB' : ($b >= 1024 ? round($b / 1024) . ' KB' : $b . ' B'); }
}

$id = (int)($_GET['id'] ?? 0);
$uid = (int)current_user_id();
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';

$q = $pdo->prepare('SELECT m.*, s.code AS subject_code, s.name AS subject_name, u.full_name AS uploader,
        (SELECT ROUND(AVG(r.rating), 1) FROM material_ratings r WHERE r.material_id = m.id) AS avg_rating,
        (SELECT COUNT(*) FROM material_ratings r WHERE r.material_id = m.id) AS rating_count
    FROM materials m JOIN subjects s ON s.id = m.subject_id JOIN users u ON u.id = m.uploader_id WHERE m.id = ?');
$q->execute([$id]);
$m = $q->fetch();

// Only approved materials are public. The owner and admins may also see pending / rejected ones.
if (!$m || ($m['status'] !== 'approved' && !$isAdmin && (int)$m['uploader_id'] !== $uid)) {
    http_response_code(404);
    page_start('Not found', $isAdmin ? 'admin' : 'student', 'materials');
    echo '<h1>Material not found</h1><p class="lead">It may have been removed or is not approved yet.</p><a class="btn blue" href="materials.php">Back to materials</a>';
    page_end();
    exit;
}

page_start($m['title'], 'student', 'materials');
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/materials.css">
<p><a href="materials.php">« Back to materials</a></p>
<div class="box detail">
  <h1 style="margin:0"><?= h($m['title']) ?></h1>
  <p class="lead" style="margin:6px 0 0"><span class="tag"><?= h($m['subject_code']) ?></span> <?= h($m['subject_name']) ?>
    · <span class="st st-<?= h($m['status']) ?>"><?= h($m['status']) ?></span></p>
  <dl>
    <dt>Description</dt><dd style="font-weight:400"><?= $m['description'] ? nl2br(h($m['description'])) : '-' ?></dd>
    <dt>Uploaded by</dt><dd><?= h($m['uploader']) ?></dd>
    <dt>Date</dt><dd><?= h(substr($m['created_at'], 0, 10)) ?></dd>
    <dt>File</dt><dd><?= h($m['original_name']) ?> (<?= h(mat_size($m['file_size'])) ?>)</dd>
    <dt>Downloads</dt><dd><?= (int)$m['download_count'] ?></dd>
    <dt>Rating</dt><dd class="star"><?= $m['rating_count'] ? '★ ' . h($m['avg_rating']) . ' / 5 (' . (int)$m['rating_count'] . ' ratings)' : 'No ratings yet' ?></dd>
  </dl>
  <a class="btn" href="download.php?id=<?= (int)$m['id'] ?>">⬇ Download</a>
</div>
<?php
$fb = __DIR__ . '/../includes/feedback.php';
if (is_file($fb) && $m['status'] === 'approved') {
    require_once $fb;
    render_feedback($pdo, (int)$m['id']);
}
page_end();
