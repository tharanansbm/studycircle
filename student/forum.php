<?php
// OWNER: Member 4 (Forum / Q&A)
// Student page: list + search questions, and ask a new question.
require_once __DIR__ . '/../includes/layout.php';
require_login();

$uid = (int)current_user_id();
$subjects = $pdo->query('SELECT id, code, name FROM subjects ORDER BY name')->fetchAll();
$err = '';
$old = ['title' => '', 'body' => '', 'subject_id' => 0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old = ['title' => trim($_POST['title'] ?? ''), 'body' => trim($_POST['body'] ?? ''), 'subject_id' => (int)($_POST['subject_id'] ?? 0)];
    $validSubjects = array_map('intval', array_column($subjects, 'id'));

    if (mb_strlen($old['title']) < 5 || mb_strlen($old['title']) > 200) $err = 'Title must be 5 to 200 characters.';
    elseif (mb_strlen($old['body']) < 10 || mb_strlen($old['body']) > 5000) $err = 'Details must be 10 to 5000 characters.';
    elseif ($old['subject_id'] !== 0 && !in_array($old['subject_id'], $validSubjects, true)) $err = 'Invalid subject.';
    else {
        $pdo->prepare('INSERT INTO forum_questions (user_id, subject_id, title, body) VALUES (?,?,?,?)')
            ->execute([$uid, $old['subject_id'] ?: null, $old['title'], $old['body']]);
        header('Location: question.php?id=' . (int)$pdo->lastInsertId());
        exit;
    }
}

// ---- list with search / filter / pages ----
$q = trim($_GET['q'] ?? '');
$subject = (int)($_GET['subject'] ?? 0);
$mine = !empty($_GET['mine']);
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$where = "fq.status = 'visible'"; $params = [];
if ($subject > 0) { $where .= ' AND fq.subject_id = ?'; $params[] = $subject; }
if ($mine) { $where .= ' AND fq.user_id = ?'; $params[] = $uid; }
if ($q !== '') { $where .= ' AND (fq.title LIKE ? OR fq.body LIKE ?)'; array_push($params, "%$q%", "%$q%"); }

$c = $pdo->prepare("SELECT COUNT(*) FROM forum_questions fq WHERE $where");
$c->execute($params);
$total = (int)$c->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$l = $pdo->prepare("SELECT fq.id, fq.title, fq.created_at, fq.accepted_answer_id, u.full_name, s.code AS subject_code,
        (SELECT COUNT(*) FROM forum_answers fa WHERE fa.question_id = fq.id AND fa.status = 'visible') AS answers
    FROM forum_questions fq JOIN users u ON u.id = fq.user_id LEFT JOIN subjects s ON s.id = fq.subject_id
    WHERE $where ORDER BY fq.created_at DESC LIMIT $perPage OFFSET $offset");
$l->execute($params);
$questions = $l->fetchAll();

function page_link($p) { $qs = $_GET; $qs['page'] = $p; return '?' . http_build_query($qs); }

page_start('Discussion Forum', 'student', 'forum');
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/forum.css">
<h1>Discussion Forum</h1>
<p class="lead">Ask academic questions and help other students by answering.</p>
<?php if ($err): ?><div class="err"><?= h($err) ?></div><?php endif; ?>

<details class="box plain" <?= $err ? 'open' : '' ?>>
  <summary style="cursor:pointer;font-weight:700;font-size:1.05rem">Ask a question</summary>
  <form method="post" style="margin-top:12px"><?= csrf_field() ?>
    Title<input name="title" maxlength="200" value="<?= h($old['title']) ?>" placeholder="Summarise your question">
    Subject (optional)<select name="subject_id"><option value="0">General</option>
      <?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>" <?= $old['subject_id'] === (int)$s['id'] ? 'selected' : '' ?>><?= h($s['code'] . ' - ' . $s['name']) ?></option><?php endforeach; ?></select>
    Details<textarea name="body" maxlength="5000" placeholder="Explain what you tried and where you are stuck"><?= h($old['body']) ?></textarea>
    <button class="btn">Post question</button>
  </form>
</details>

<form class="filters" method="get">
  <input name="q" value="<?= h($q) ?>" placeholder="Search questions">
  <select name="subject"><option value="0">All subjects</option>
    <?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>" <?= $subject === (int)$s['id'] ? 'selected' : '' ?>><?= h($s['code']) ?></option><?php endforeach; ?></select>
  <label style="display:flex;align-items:center;gap:6px"><input type="checkbox" name="mine" value="1" <?= $mine ? 'checked' : '' ?>> My questions</label>
  <button class="btn">Filter</button>
  <?php if ($q !== '' || $subject > 0 || $mine): ?><a class="btn blue" href="forum.php">Reset</a><?php endif; ?>
</form>

<div class="box qlist">
  <?php foreach ($questions as $qq): ?>
  <div class="q">
    <div class="qcount <?= $qq['accepted_answer_id'] ? 'solved' : '' ?>"><b><?= (int)$qq['answers'] ?></b><small><?= $qq['accepted_answer_id'] ? 'solved' : 'answers' ?></small></div>
    <div class="qmain"><a class="title" href="question.php?id=<?= (int)$qq['id'] ?>"><?= h($qq['title']) ?></a>
      <div class="meta"><?php if ($qq['subject_code']): ?><span class="tag"><?= h($qq['subject_code']) ?></span><?php endif; ?>
        <span>asked by <?= h($qq['full_name']) ?></span><span><?= h(substr($qq['created_at'], 0, 16)) ?></span></div></div>
  </div>
  <?php endforeach; ?>
  <?php if (!$questions): ?><p class="lead" style="margin:0">No questions found. Be the first to ask!</p><?php endif; ?>
</div>
<?php if ($pages > 1): ?>
<div class="pager">
  <?php if ($page > 1): ?><a href="<?= h(page_link($page - 1)) ?>">« Prev</a><?php endif; ?>
  <?php for ($i = 1; $i <= $pages; $i++): ?><?= $i === $page ? '<span class="cur">' . $i . '</span>' : '<a href="' . h(page_link($i)) . '">' . $i . '</a>' ?><?php endfor; ?>
  <?php if ($page < $pages): ?><a href="<?= h(page_link($page + 1)) ?>">Next »</a><?php endif; ?>
</div>
<?php endif; ?>
<?php page_end(); ?>
