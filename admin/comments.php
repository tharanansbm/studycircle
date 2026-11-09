<?php
// OWNER: Member 5 (Ratings and Comments)
// Admin page: moderate comments and see rating summaries.
require_once __DIR__ . '/../includes/layout.php';
require_admin();

$tab = ($_GET['tab'] ?? 'comments') === 'ratings' ? 'ratings' : 'comments';
$search = trim($_GET['q'] ?? '');
$msg = $_SESSION['flash_ok'] ?? '';
unset($_SESSION['flash_ok']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'delete_comment') {
        $pdo->prepare('DELETE FROM material_comments WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        $_SESSION['flash_ok'] = 'Comment deleted.';
    }
    if (($_POST['action'] ?? '') === 'reset_ratings') {
        $pdo->prepare('DELETE FROM material_ratings WHERE material_id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        $_SESSION['flash_ok'] = 'All ratings of that material were cleared.';
    }
    header('Location: comments.php?tab=' . $tab); exit;
}

$like = "%$search%";
if ($tab === 'comments') {
    $st = $pdo->prepare('SELECT c.id, c.comment, c.created_at, u.full_name, u.student_id, m.id AS material_id, m.title
        FROM material_comments c JOIN users u ON u.id = c.user_id JOIN materials m ON m.id = c.material_id
        WHERE c.comment LIKE ? OR u.full_name LIKE ? OR m.title LIKE ? ORDER BY c.created_at DESC LIMIT 200');
    $st->execute([$like, $like, $like]);
} else {
    $st = $pdo->prepare('SELECT m.id, m.title, s.code, COUNT(r.id) AS cnt, ROUND(AVG(r.rating), 1) AS avg_rating,
            SUM(r.rating = 5) AS s5, SUM(r.rating = 4) AS s4, SUM(r.rating = 3) AS s3, SUM(r.rating = 2) AS s2, SUM(r.rating = 1) AS s1
        FROM materials m JOIN subjects s ON s.id = m.subject_id JOIN material_ratings r ON r.material_id = m.id
        WHERE m.title LIKE ? GROUP BY m.id, m.title, s.code ORDER BY avg_rating DESC, cnt DESC');
    $st->execute([$like]);
}
$rows = $st->fetchAll();
$totalComments = (int)$pdo->query('SELECT COUNT(*) FROM material_comments')->fetchColumn();
$totalRatings = (int)$pdo->query('SELECT COUNT(*) FROM material_ratings')->fetchColumn();

page_start('Moderate Comments', 'admin', 'comments');
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/feedback.css">
<h1>Ratings and Comments</h1><p class="lead">Remove inappropriate comments and review how materials are rated.</p>
<?php if ($msg): ?><div class="ok"><?= h($msg) ?></div><?php endif; ?>
<div class="tabs">
  <a class="<?= $tab === 'comments' ? 'on' : '' ?>" href="?tab=comments">Comments (<?= $totalComments ?>)</a>
  <a class="<?= $tab === 'ratings' ? 'on' : '' ?>" href="?tab=ratings">Ratings (<?= $totalRatings ?>)</a>
</div>
<div class="box">
  <form class="inline" method="get"><input type="hidden" name="tab" value="<?= h($tab) ?>">
    <input name="q" value="<?= h($search) ?>" placeholder="<?= $tab === 'comments' ? 'Search comment, student or material' : 'Search material title' ?>"><button class="btn">Search</button></form>
  <div style="overflow-x:auto">
  <?php if ($tab === 'comments'): ?>
  <table><tr><th>Comment</th><th>By</th><th>Material</th><th>Date</th><th>Action</th></tr>
    <?php foreach ($rows as $r): ?>
    <tr><td style="max-width:360px"><?= h(mb_strimwidth($r['comment'], 0, 160, '…')) ?></td>
      <td><?= h($r['full_name']) ?><br><small><?= h($r['student_id']) ?></small></td>
      <td><a href="../student/material_view.php?id=<?= (int)$r['material_id'] ?>"><?= h($r['title']) ?></a></td>
      <td><?= h(substr($r['created_at'], 0, 10)) ?></td>
      <td><form method="post" onsubmit="return confirm('Delete this comment?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete_comment"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn red">Delete</button></form></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5">No comments found.</td></tr><?php endif; ?>
  </table>
  <?php else: ?>
  <table><tr><th>Material</th><th>Average</th><th>Ratings</th><th>Distribution</th><th>Action</th></tr>
    <?php foreach ($rows as $r): ?>
    <tr><td><?= h($r['title']) ?> <span class="tag"><?= h($r['code']) ?></span></td>
      <td class="fb-stars" style="white-space:nowrap">★ <?= h($r['avg_rating']) ?></td><td><?= (int)$r['cnt'] ?></td>
      <td><div class="dist">
        <?php foreach ([5, 4, 3, 2, 1] as $n): $v = (int)$r['s' . $n]; ?>
          <span><?= $n ?>★</span><span class="bar"><i style="width:<?= $r['cnt'] ? round($v / $r['cnt'] * 100) : 0 ?>%"></i></span><span><?= $v ?></span>
        <?php endforeach; ?></div></td>
      <td><form method="post" onsubmit="return confirm('Clear all ratings of this material?')"><?= csrf_field() ?><input type="hidden" name="action" value="reset_ratings"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn red">Clear ratings</button></form></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5">No ratings yet.</td></tr><?php endif; ?>
  </table>
  <?php endif; ?>
  </div>
</div>
<?php page_end(); ?>
