<?php
// OWNER: Member 5 (Ratings and Comments)
// Stand-alone page: ratings + comments for one material (?id=).
// Use it to test your module before Member 3's material_view.php is merged.
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/feedback.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$q = $pdo->prepare("SELECT m.id, m.title, s.code FROM materials m JOIN subjects s ON s.id = m.subject_id WHERE m.id = ? AND m.status = 'approved'");
$q->execute([$id]);
$m = $q->fetch();

page_start('Ratings and Comments', 'student', 'materials');
if (!$m) {
    echo '<h1>Material not found</h1><p class="lead">Only approved materials can be rated.</p>';
} else {
    echo '<h1>' . h($m['title']) . '</h1><p class="lead"><span class="tag">' . h($m['code']) . '</span> Ratings and comments</p>';
    render_feedback($pdo, (int)$m['id']);
}
page_end();
