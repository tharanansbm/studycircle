<?php
// OWNER: Member 4 (Forum / Q&A)
// Student page: one question with its answers. Answer, edit, delete, accept an answer.
require_once __DIR__ . '/../includes/layout.php';
require_login();

$id = (int)($_GET['id'] ?? $_POST['qid'] ?? 0);
$uid = (int)current_user_id();
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';

$st = $pdo->prepare('SELECT fq.*, u.full_name, s.code AS subject_code FROM forum_questions fq
                     JOIN users u ON u.id = fq.user_id LEFT JOIN subjects s ON s.id = fq.subject_id WHERE fq.id = ?');
$st->execute([$id]);
$question = $st->fetch();
if (!$question || ($question['status'] === 'hidden' && !$isAdmin && (int)$question['user_id'] !== $uid)) {
    http_response_code(404);
    page_start('Not found', 'student', 'forum');
    echo '<h1>Question not found</h1><a class="btn blue" href="forum.php">Back to forum</a>';
    page_end();
    exit;
}
$isOwner = (int)$question['user_id'] === $uid;

$msg = $_SESSION['flash_ok'] ?? '';
$err = $_SESSION['flash_err'] ?? '';
unset($_SESSION['flash_ok'], $_SESSION['flash_err']);

function go($id, $text, $type = 'flash_ok') { $_SESSION[$type] = $text; header('Location: question.php?id=' . $id); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $aid = (int)($_POST['aid'] ?? 0);

    if ($action === 'answer') {
        $body = trim($_POST['body'] ?? '');
        if (mb_strlen($body) < 3 || mb_strlen($body) > 5000) go($id, 'Answer must be 3 to 5000 characters.', 'flash_err');
        $pdo->prepare('INSERT INTO forum_answers (question_id, user_id, body) VALUES (?,?,?)')->execute([$id, $uid, $body]);
        go($id, 'Your answer was posted.');
    }
    if ($action === 'update_question' && ($isOwner || $isAdmin)) {
        $title = trim($_POST['title'] ?? ''); $body = trim($_POST['body'] ?? '');
        if (mb_strlen($title) < 5 || mb_strlen($title) > 200 || mb_strlen($body) < 10 || mb_strlen($body) > 5000) go($id, 'Please check the title (5-200) and details (10-5000).', 'flash_err');
        $pdo->prepare('UPDATE forum_questions SET title=?, body=? WHERE id=?')->execute([$title, $body, $id]);
        go($id, 'Question updated.');
    }
    if ($action === 'delete_question' && ($isOwner || $isAdmin)) {
        $pdo->prepare('DELETE FROM forum_questions WHERE id = ?')->execute([$id]);
        $_SESSION['flash_ok'] = 'Question deleted.';
        header('Location: forum.php'); exit;
    }
    if (in_array($action, ['update_answer', 'delete_answer', 'accept', 'unaccept'], true)) {
        $a = $pdo->prepare('SELECT * FROM forum_answers WHERE id = ? AND question_id = ?');
        $a->execute([$aid, $id]);
        $ans = $a->fetch();
        if (!$ans) go($id, 'Answer not found.', 'flash_err');
        $ansOwner = (int)$ans['user_id'] === $uid;

        if ($action === 'update_answer' && $ansOwner) {
            $body = trim($_POST['body'] ?? '');
            if (mb_strlen($body) < 3 || mb_strlen($body) > 5000) go($id, 'Answer must be 3 to 5000 characters.', 'flash_err');
            $pdo->prepare('UPDATE forum_answers SET body=? WHERE id=?')->execute([$body, $aid]);
            go($id, 'Answer updated.');
        }
        if ($action === 'delete_answer' && ($ansOwner || $isAdmin)) {
            $pdo->prepare('DELETE FROM forum_answers WHERE id = ?')->execute([$aid]);
            $pdo->prepare('UPDATE forum_questions SET accepted_answer_id = NULL WHERE id = ? AND accepted_answer_id = ?')->execute([$id, $aid]);
            go($id, 'Answer deleted.');
        }
        if ($action === 'accept' && $isOwner) {
            $pdo->prepare('UPDATE forum_questions SET accepted_answer_id = ? WHERE id = ?')->execute([$aid, $id]);
            go($id, 'Marked as the accepted answer.');
        }
        if ($action === 'unaccept' && $isOwner) {
            $pdo->prepare('UPDATE forum_questions SET accepted_answer_id = NULL WHERE id = ?')->execute([$id]);
            go($id, 'Accepted answer removed.');
        }
    }
    go($id, 'That action is not allowed.', 'flash_err');
}

$answers = $pdo->prepare("SELECT fa.*, u.full_name FROM forum_answers fa JOIN users u ON u.id = fa.user_id
                          WHERE fa.question_id = ? " . ($isAdmin ? '' : "AND fa.status = 'visible'") . "
                          ORDER BY (fa.id = ?) DESC, fa.created_at ASC");
$answers->execute([$id, (int)$question['accepted_answer_id']]);
$answers = $answers->fetchAll();

$editQuestion = !empty($_GET['edit']) && ($isOwner || $isAdmin);
$editAnswer = (int)($_GET['edit_answer'] ?? 0);

page_start($question['title'], 'student', 'forum');
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/forum.css">
<p><a href="forum.php">« Back to forum</a></p>
<?php if ($msg): ?><div class="ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="err"><?= h($err) ?></div><?php endif; ?>

<div class="box plain">
<?php if ($editQuestion): ?>
  <h2>Edit question</h2>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="update_question"><input type="hidden" name="qid" value="<?= $id ?>">
    Title<input name="title" maxlength="200" value="<?= h($question['title']) ?>">
    Details<textarea name="body" maxlength="5000"><?= h($question['body']) ?></textarea>
    <button class="btn">Save</button> <a class="btn blue" href="question.php?id=<?= $id ?>">Cancel</a></form>
<?php else: ?>
  <h1 style="margin:0"><?= h($question['title']) ?></h1>
  <div class="meta"><?php if ($question['subject_code']): ?><span class="tag"><?= h($question['subject_code']) ?></span><?php endif; ?>
    <span>asked by <?= h($question['full_name']) ?></span><span><?= h(substr($question['created_at'], 0, 16)) ?></span>
    <?php if ($question['status'] === 'hidden'): ?><span class="badge-hide">hidden by admin</span><?php endif; ?></div>
  <p style="line-height:1.65"><?= nl2br(h($question['body'])) ?></p>
  <?php if ($isOwner || $isAdmin): ?>
  <div class="actions"><a class="btn blue" href="?id=<?= $id ?>&edit=1">Edit</a>
    <form method="post" onsubmit="return confirm('Delete this question and all its answers?')"><?= csrf_field() ?>
      <input type="hidden" name="action" value="delete_question"><input type="hidden" name="qid" value="<?= $id ?>"><button class="btn red">Delete</button></form></div>
  <?php endif; ?>
<?php endif; ?>
</div>

<h2><?= count($answers) ?> answer<?= count($answers) === 1 ? '' : 's' ?></h2>
<?php foreach ($answers as $a): $mineA = (int)$a['user_id'] === $uid; $accepted = (int)$question['accepted_answer_id'] === (int)$a['id']; ?>
<div class="answer <?= $accepted ? 'accepted' : '' ?>">
  <div class="who"><span><b><?= h($a['full_name']) ?></b> · <?= h(substr($a['created_at'], 0, 16)) ?>
    <?= $accepted ? ' <span class="badge-ok">✔ accepted</span>' : '' ?><?= $a['status'] === 'hidden' ? ' <span class="badge-hide">hidden</span>' : '' ?></span></div>
  <?php if ($editAnswer === (int)$a['id'] && $mineA): ?>
    <form method="post" class="plain"><?= csrf_field() ?><input type="hidden" name="action" value="update_answer"><input type="hidden" name="qid" value="<?= $id ?>"><input type="hidden" name="aid" value="<?= (int)$a['id'] ?>">
      <textarea name="body" maxlength="5000"><?= h($a['body']) ?></textarea><button class="btn">Save</button> <a class="btn blue" href="question.php?id=<?= $id ?>">Cancel</a></form>
  <?php else: ?>
    <div class="body"><?= nl2br(h($a['body'])) ?></div>
    <div class="actions">
      <?php if ($isOwner): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="qid" value="<?= $id ?>"><input type="hidden" name="aid" value="<?= (int)$a['id'] ?>">
          <input type="hidden" name="action" value="<?= $accepted ? 'unaccept' : 'accept' ?>"><button class="btn"><?= $accepted ? 'Remove accepted' : '✔ Accept answer' ?></button></form>
      <?php endif; ?>
      <?php if ($mineA): ?><a class="btn blue" href="?id=<?= $id ?>&edit_answer=<?= (int)$a['id'] ?>">Edit</a><?php endif; ?>
      <?php if ($mineA || $isAdmin): ?>
        <form method="post" onsubmit="return confirm('Delete this answer?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete_answer"><input type="hidden" name="qid" value="<?= $id ?>"><input type="hidden" name="aid" value="<?= (int)$a['id'] ?>"><button class="btn red">Delete</button></form>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>
<?php endforeach; ?>
<?php if (!$answers): ?><p class="lead">No answers yet.</p><?php endif; ?>

<?php if ($question['status'] === 'visible'): ?>
<div class="box plain"><h2>Your answer</h2>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="answer"><input type="hidden" name="qid" value="<?= $id ?>">
    <textarea name="body" maxlength="5000" placeholder="Write your answer"></textarea><button class="btn">Post answer</button></form></div>
<?php endif; ?>
<?php page_end(); ?>
