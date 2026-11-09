<?php
// OWNER: Team Leader (Study Groups)
// Student page: browse and search study groups, create a group, join or leave.
require_once __DIR__ . '/../includes/layout.php';
require_login();

$uid = (int)current_user_id();
$msg = $_SESSION['flash_ok'] ?? '';
$err = $_SESSION['flash_err'] ?? '';
unset($_SESSION['flash_ok'], $_SESSION['flash_err']);

$subjects = $pdo->query('SELECT id, code, name FROM subjects ORDER BY name')->fetchAll();
$subjectIds = array_map('intval', array_column($subjects, 'id'));
$old = ['name' => '', 'description' => '', 'subject_id' => 0, 'max_members' => 10];

function go_to($url, $text, $type = 'flash_ok') { $_SESSION[$type] = $text; header('Location: ' . $url); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $old = ['name' => trim($_POST['name'] ?? ''), 'description' => trim($_POST['description'] ?? ''),
                'subject_id' => (int)($_POST['subject_id'] ?? 0), 'max_members' => (int)($_POST['max_members'] ?? 0)];
        if (mb_strlen($old['name']) < 3 || mb_strlen($old['name']) > 120) $err = 'Group name must be 3 to 120 characters.';
        elseif (mb_strlen($old['description']) > 1000) $err = 'Description is too long (max 1000 characters).';
        elseif ($old['subject_id'] !== 0 && !in_array($old['subject_id'], $subjectIds, true)) $err = 'Invalid subject.';
        elseif ($old['max_members'] < 2 || $old['max_members'] > 100) $err = 'Maximum members must be between 2 and 100.';
        else {
            $pdo->prepare('INSERT INTO study_groups (owner_id, subject_id, name, description, max_members) VALUES (?,?,?,?,?)')
                ->execute([$uid, $old['subject_id'] ?: null, $old['name'], $old['description'], $old['max_members']]);
            $gid = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO group_members (group_id, user_id) VALUES (?,?)')->execute([$gid, $uid]);   // the creator is the first member
            go_to('group.php?id=' . $gid, 'Group created. Invite your friends to join!');
        }
    }

    if ($action === 'join' || $action === 'leave') {
        $gid = (int)($_POST['gid'] ?? 0);
        $q = $pdo->prepare('SELECT g.*, (SELECT COUNT(*) FROM group_members WHERE group_id = g.id) AS members FROM study_groups g WHERE g.id = ?');
        $q->execute([$gid]);
        $g = $q->fetch();
        if (!$g) go_to('groups.php', 'Group not found.', 'flash_err');
        $in = $pdo->prepare('SELECT COUNT(*) FROM group_members WHERE group_id = ? AND user_id = ?');
        $in->execute([$gid, $uid]);
        $isMember = (int)$in->fetchColumn() > 0;

        if ($action === 'join') {
            if ($isMember) go_to('groups.php', 'You are already in this group.', 'flash_err');
            if ((int)$g['members'] >= (int)$g['max_members']) go_to('groups.php', 'This group is full.', 'flash_err');
            $pdo->prepare('INSERT INTO group_members (group_id, user_id) VALUES (?,?)')->execute([$gid, $uid]);
            go_to('groups.php', 'You joined "' . $g['name'] . '".');
        }
        if ((int)$g['owner_id'] === $uid) go_to('groups.php', 'The owner cannot leave. Delete the group instead.', 'flash_err');
        $pdo->prepare('DELETE FROM group_members WHERE group_id = ? AND user_id = ?')->execute([$gid, $uid]);
        go_to('groups.php', 'You left the group.');
    }
}

$q = trim($_GET['q'] ?? '');
$subject = (int)($_GET['subject'] ?? 0);
$mine = !empty($_GET['mine']);

$where = '1=1';
$params = [$uid];                                   // first placeholder belongs to the is_member sub-query
if ($mine) { $where .= ' AND g.id IN (SELECT group_id FROM group_members WHERE user_id = ?)'; $params[] = $uid; }
if ($subject > 0) { $where .= ' AND g.subject_id = ?'; $params[] = $subject; }
if ($q !== '') { $where .= ' AND (g.name LIKE ? OR g.description LIKE ?)'; array_push($params, "%$q%", "%$q%"); }

$l = $pdo->prepare("SELECT g.*, s.code AS subject_code, u.full_name AS owner_name,
        (SELECT COUNT(*) FROM group_members gm WHERE gm.group_id = g.id) AS members,
        (SELECT COUNT(*) FROM group_members gm WHERE gm.group_id = g.id AND gm.user_id = ?) AS is_member
    FROM study_groups g LEFT JOIN subjects s ON s.id = g.subject_id JOIN users u ON u.id = g.owner_id
    WHERE $where ORDER BY g.created_at DESC LIMIT 100");
$l->execute($params);
$groups = $l->fetchAll();

page_start('Study Groups', 'student', 'groups');
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/groups.css">
<h1>Study Groups</h1><p class="lead">Learn together: join a group or start your own.</p>
<?php if ($msg): ?><div class="ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="err"><?= h($err) ?></div><?php endif; ?>

<details class="box plain" <?= ($err && ($_POST['action'] ?? '') === 'create') ? 'open' : '' ?>>
  <summary style="cursor:pointer;font-weight:700;font-size:1.05rem">Create a study group</summary>
  <form method="post" style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="action" value="create">
    <div class="form-grid">
      <div>Group name<input name="name" maxlength="120" value="<?= h($old['name']) ?>" placeholder="e.g. WAD Project Team"></div>
      <div>Subject (optional)<select name="subject_id"><option value="0">General</option>
        <?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)$old['subject_id'] === (int)$s['id'] ? 'selected' : '' ?>><?= h($s['code'] . ' - ' . $s['name']) ?></option><?php endforeach; ?></select></div>
      <div class="full">Description<textarea name="description" maxlength="1000" placeholder="What will the group study?"><?= h($old['description']) ?></textarea></div>
      <div>Maximum members<input type="number" name="max_members" min="2" max="100" value="<?= (int)$old['max_members'] ?>"></div>
    </div>
    <button class="btn">Create group</button>
  </form>
</details>

<form class="filters" method="get">
  <input name="q" value="<?= h($q) ?>" placeholder="Search groups">
  <select name="subject"><option value="0">All subjects</option>
    <?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>" <?= $subject === (int)$s['id'] ? 'selected' : '' ?>><?= h($s['code']) ?></option><?php endforeach; ?></select>
  <label style="display:flex;align-items:center;gap:6px"><input type="checkbox" name="mine" value="1" <?= $mine ? 'checked' : '' ?>> My groups</label>
  <button class="btn">Filter</button>
  <?php if ($q !== '' || $subject > 0 || $mine): ?><a class="btn blue" href="groups.php">Reset</a><?php endif; ?>
</form>

<?php if (!$groups): ?>
  <div class="box"><p class="lead" style="margin:0">No groups found. Create the first one above!</p></div>
<?php else: ?>
<div class="ggrid">
  <?php foreach ($groups as $g): $full = (int)$g['members'] >= (int)$g['max_members']; $isOwner = (int)$g['owner_id'] === $uid; ?>
  <div class="gcard">
    <div class="meta"><?php if ($g['subject_code']): ?><span class="tag"><?= h($g['subject_code']) ?></span><?php endif; ?>
      <?php if ($isOwner): ?><span class="badge-ok">owner</span><?php elseif ($g['is_member']): ?><span class="badge-ok">joined</span><?php elseif ($full): ?><span class="badge-bad">full</span><?php endif; ?></div>
    <h3><a href="group.php?id=<?= (int)$g['id'] ?>"><?= h($g['name']) ?></a></h3>
    <p><?= h(mb_strimwidth((string)$g['description'], 0, 110, '…')) ?></p>
    <div class="meta"><span>👥 <?= (int)$g['members'] ?> / <?= (int)$g['max_members'] ?></span><span>by <?= h($g['owner_name']) ?></span></div>
    <div class="foot">
      <a class="btn blue" href="group.php?id=<?= (int)$g['id'] ?>">View</a>
      <?php if (!$g['is_member'] && !$full): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="join"><input type="hidden" name="gid" value="<?= (int)$g['id'] ?>"><button class="btn">Join</button></form>
      <?php elseif ($g['is_member'] && !$isOwner): ?>
        <form method="post" onsubmit="return confirm('Leave this group?')"><?= csrf_field() ?><input type="hidden" name="action" value="leave"><input type="hidden" name="gid" value="<?= (int)$g['id'] ?>"><button class="btn red">Leave</button></form>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php page_end(); ?>
