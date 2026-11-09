<?php
// OWNER: Member 4 (Forum / Q&A)
// Admin page: moderate questions and answers (hide / show / delete).
require_once __DIR__ . '/../includes/layout.php';
require_admin();

$tab = ($_GET['tab'] ?? 'questions') === 'answers' ? 'answers' : 'questions';
$search = trim($_GET['q'] ?? '');
$msg = $_SESSION['flash_ok'] ?? '';
unset($_SESSION['flash_ok']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $type = ($_POST['type'] ?? '') === 'answer' ? 'forum_answers' : 'forum_questions';   // table name from a fixed list
    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'hide' || $action === 'show') {
        $pdo->prepare("UPDATE $type SET status = ? WHERE id = ?")->execute([$action === 'hide' ? 'hidden' : 'visible', $id]);
        $_SESSION['flash_ok'] = $action === 'hide' ? 'Hidden from students.' : 'Visible again.';
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM $type WHERE id = ?")->execute([$id]);
        $_SESSION['flash_ok'] = 'Deleted.';
    }
    header('Location: forum.php?tab=' . ($type === 'forum_answers' ? 'answers' : 'questions')); exit;
}

$like = "%$search%";
if ($tab === 'questions') {
    $st = $pdo->prepare("SELECT fq.id, fq.title AS text, fq.status, fq.created_at, u.full_name,
            (SELECT COUNT(*) FROM forum_answers fa WHERE fa.question_id = fq.id) AS answers
        FROM forum_questions fq JOIN users u ON u.id = fq.user_id
        WHERE (fq.title LIKE ? OR fq.body LIKE ? OR u.full_name LIKE ?) ORDER BY fq.created_at DESC LIMIT 200");
    $st->execute([$like, $like, $like]);
} else {
    $st = $pdo->prepare("SELECT fa.id, fa.body AS text, fa.status, fa.created_at, fa.question_id, u.full_name, fq.title AS question_title
        FROM forum_answers fa JOIN users u ON u.id = fa.user_id JOIN forum_questions fq ON fq.id = fa.question_id
        WHERE (fa.body LIKE ? OR u.full_name LIKE ?) ORDER BY fa.created_at DESC LIMIT 200");
    $st->execute([$like, $like]);
}
$rows = $st->fetchAll();
$totals = [
    'questions' => (int)$pdo->query('SELECT COUNT(*) FROM forum_questions')->fetchColumn(),
    'answers'   => (int)$pdo->query('SELECT COUNT(*) FROM forum_answers')->fetchColumn(),
];

page_start('Moderate Forum', 'admin', 'forum');
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/forum.css">
<h1>Moderate Forum</h1><p class="lead">Hide or delete inappropriate questions and answers.</p>
<?php if ($msg): ?><div class="ok"><?= h($msg) ?></div><?php endif; ?>
<div class="tabs">
  <a class="<?= $tab === 'questions' ? 'on' : '' ?>" href="?tab=questions">Questions (<?= $totals['questions'] ?>)</a>
  <a class="<?= $tab === 'answers' ? 'on' : '' ?>" href="?tab=answers">Answers (<?= $totals['answers'] ?>)</a>
</div>
<div class="box">
  <form class="inline" method="get"><input type="hidden" name="tab" value="<?= h($tab) ?>">
    <input name="q" value="<?= h($search) ?>" placeholder="Search text or student name"><button class="btn">Search</button></form>
  <div style="overflow-x:auto"><table>
    <tr><th><?= $tab === 'questions' ? 'Question' : 'Answer' ?></th><th>By</th><?= $tab === 'questions' ? '<th>Answers</th>' : '<th>On question</th>' ?><th>Date</th><th>Status</th><th>Actions</th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td style="max-width:340px"><?= h(mb_strimwidth($r['text'], 0, 120, '…')) ?></td>
      <td><?= h($r['full_name']) ?></td>
      <?php if ($tab === 'questions'): ?><td><?= (int)$r['answers'] ?></td>
      <?php else: ?><td><a href="../student/question.php?id=<?= (int)$r['question_id'] ?>"><?= h(mb_strimwidth($r['question_title'], 0, 40, '…')) ?></a></td><?php endif; ?>
      <td><?= h(substr($r['created_at'], 0, 10)) ?></td>
      <td><span class="<?= $r['status'] === 'visible' ? 'badge-ok' : 'badge-hide' ?>"><?= h($r['status']) ?></span></td>
      <td style="white-space:nowrap">
        <?php if ($tab === 'questions'): ?><a class="btn blue" href="../student/question.php?id=<?= (int)$r['id'] ?>">View</a><?php endif; ?>
        <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="type" value="<?= $tab === 'answers' ? 'answer' : 'question' ?>">
          <input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="<?= $r['status'] === 'visible' ? 'hide' : 'show' ?>">
          <button class="btn"><?= $r['status'] === 'visible' ? 'Hide' : 'Show' ?></button></form>
        <form method="post" style="display:inline" onsubmit="return confirm('Delete permanently?')"><?= csrf_field() ?><input type="hidden" name="type" value="<?= $tab === 'answers' ? 'answer' : 'question' ?>">
          <input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn red">Delete</button></form>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6">Nothing found.</td></tr><?php endif; ?>
  </table></div>
</div>
<?php page_end(); ?>
