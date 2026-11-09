<?php
// OWNER: Member 5 (Ratings and Comments)
// Reusable block: star rating + comments for one material.
// Member 3's student/material_view.php calls render_feedback($pdo, $materialId).
require_once __DIR__ . '/auth.php';

// Where to go after a rating / comment action.
function feedback_back_url($materialId) {
    $viewer = __DIR__ . '/../student/material_view.php';
    return BASE_URL . (is_file($viewer) ? '/student/material_view.php?id=' : '/student/feedback.php?id=') . (int)$materialId;
}

function feedback_summary(PDO $pdo, $materialId, $userId) {
    $s = $pdo->prepare('SELECT COUNT(*) AS c, ROUND(AVG(rating), 1) AS a FROM material_ratings WHERE material_id = ?');
    $s->execute([$materialId]);
    $row = $s->fetch();
    $m = $pdo->prepare('SELECT rating FROM material_ratings WHERE material_id = ? AND user_id = ?');
    $m->execute([$materialId, $userId]);
    $mine = $m->fetchColumn();
    return ['count' => (int)$row['c'], 'avg' => $row['a'] !== null ? (float)$row['a'] : 0.0, 'mine' => $mine !== false ? (int)$mine : 0];
}

function feedback_stars($value) {
    $full = (int)round($value);
    $html = '<span class="fb-stars">';
    for ($i = 1; $i <= 5; $i++) $html .= $i <= $full ? '★' : '<span class="off">★</span>';
    return $html . '</span>';
}

function render_feedback(PDO $pdo, $materialId) {
    $materialId = (int)$materialId;
    $uid = (int)current_user_id();
    $isAdmin = ($_SESSION['role'] ?? '') === 'admin';
    $sum = feedback_summary($pdo, $materialId, $uid);
    $action = BASE_URL . '/student/feedback_action.php';
    $back = feedback_back_url($materialId);

    $ok = $_SESSION['fb_ok'] ?? ''; $err = $_SESSION['fb_err'] ?? '';
    unset($_SESSION['fb_ok'], $_SESSION['fb_err']);

    $c = $pdo->prepare('SELECT c.*, u.full_name FROM material_comments c JOIN users u ON u.id = c.user_id
                        WHERE c.material_id = ? ORDER BY c.created_at DESC LIMIT 100');
    $c->execute([$materialId]);
    $comments = $c->fetchAll();
    $editId = (int)($_GET['edit_comment'] ?? 0);
    ?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/feedback.css">
<div class="fb" id="feedback">
  <?php if ($ok): ?><div class="ok"><?= h($ok) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="err"><?= h($err) ?></div><?php endif; ?>

  <div class="box">
    <h2>Ratings</h2>
    <div class="fb-sum">
      <div class="fb-avg"><?= $sum['count'] ? number_format($sum['avg'], 1) : '–' ?></div>
      <div><?= feedback_stars($sum['avg']) ?><div class="fb-count"><?= $sum['count'] ?> rating<?= $sum['count'] === 1 ? '' : 's' ?></div></div>
    </div>
    <form method="post" action="<?= h($action) ?>" style="margin-top:14px"><?= csrf_field() ?>
      <input type="hidden" name="material_id" value="<?= $materialId ?>">
      <input type="hidden" name="action" value="rate">
      <b><?= $sum['mine'] ? 'Your rating (click to change)' : 'Rate this material' ?></b><br>
      <div class="rate">
        <?php for ($i = 5; $i >= 1; $i--): ?>
          <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" <?= $sum['mine'] === $i ? 'checked' : '' ?>><label for="star<?= $i ?>" title="<?= $i ?> star<?= $i > 1 ? 's' : '' ?>">★</label>
        <?php endfor; ?>
      </div>
      <div><button class="btn">Save rating</button></div>
    </form>
    <?php if ($sum['mine']): ?>
    <form method="post" action="<?= h($action) ?>" style="margin-top:6px"><?= csrf_field() ?>
      <input type="hidden" name="material_id" value="<?= $materialId ?>"><input type="hidden" name="action" value="rate_remove">
      <button class="btn red">Remove my rating</button></form>
    <?php endif; ?>
  </div>

  <div class="box plain">
    <h2>Comments (<?= count($comments) ?>)</h2>
    <form method="post" action="<?= h($action) ?>"><?= csrf_field() ?>
      <input type="hidden" name="material_id" value="<?= $materialId ?>"><input type="hidden" name="action" value="comment_add">
      <textarea name="comment" maxlength="1000" placeholder="Share your thoughts about this material"></textarea>
      <button class="btn">Post comment</button>
    </form>
    <div style="margin-top:14px">
    <?php foreach ($comments as $cm): $mine = (int)$cm['user_id'] === $uid; ?>
      <div class="cmt">
        <div class="who"><span><b><?= h($cm['full_name']) ?></b> · <?= h(substr($cm['created_at'], 0, 16)) ?><?= $cm['updated_at'] !== $cm['created_at'] ? ' (edited)' : '' ?></span></div>
        <?php if ($editId === (int)$cm['id'] && $mine): ?>
          <form method="post" action="<?= h($action) ?>"><?= csrf_field() ?>
            <input type="hidden" name="material_id" value="<?= $materialId ?>"><input type="hidden" name="action" value="comment_update"><input type="hidden" name="comment_id" value="<?= (int)$cm['id'] ?>">
            <textarea name="comment" maxlength="1000"><?= h($cm['comment']) ?></textarea>
            <button class="btn">Save</button> <a class="btn blue" href="<?= h($back) ?>#feedback">Cancel</a></form>
        <?php else: ?>
          <div class="txt"><?= nl2br(h($cm['comment'])) ?></div>
          <?php if ($mine || $isAdmin): ?>
          <div class="acts">
            <?php if ($mine): ?><a class="btn blue" href="<?= h($back . (strpos($back, '?') !== false ? '&' : '?') . 'edit_comment=' . (int)$cm['id']) ?>#feedback">Edit</a><?php endif; ?>
            <form method="post" action="<?= h($action) ?>" onsubmit="return confirm('Delete this comment?')"><?= csrf_field() ?>
              <input type="hidden" name="material_id" value="<?= $materialId ?>"><input type="hidden" name="action" value="comment_delete"><input type="hidden" name="comment_id" value="<?= (int)$cm['id'] ?>">
              <button class="btn red">Delete</button></form>
          </div>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    <?php if (!$comments): ?><p class="lead" style="margin:0">No comments yet. Start the discussion!</p><?php endif; ?>
    </div>
  </div>
</div>
<?php
}
