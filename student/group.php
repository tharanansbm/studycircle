<?php
// OWNER: Team Leader (Study Groups)
// Student page: one group with members and upcoming sessions. Owner can edit, delete, remove members.
require_once __DIR__ . '/../includes/layout.php';
require_login();
date_default_timezone_set('Asia/Colombo');

$id = (int)($_GET['id'] ?? $_POST['gid'] ?? 0);
$uid = (int)current_user_id();
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';

$q = $pdo->prepare('SELECT g.*, s.code AS subject_code, s.name AS subject_name, u.full_name AS owner_name
                    FROM study_groups g LEFT JOIN subjects s ON s.id = g.subject_id JOIN users u ON u.id = g.owner_id WHERE g.id = ?');
$q->execute([$id]);
$g = $q->fetch();
if (!$g) {
    http_response_code(404);
    page_start('Not found', 'student', 'groups');
    echo '<h1>Group not found</h1><a class="btn blue" href="groups.php">Back to groups</a>';
    page_end();
    exit;
}
$isOwner = (int)$g['owner_id'] === $uid;

$cnt = $pdo->prepare('SELECT COUNT(*) FROM group_members WHERE group_id = ?');
$cnt->execute([$id]);
$memberCount = (int)$cnt->fetchColumn();
$in = $pdo->prepare('SELECT COUNT(*) FROM group_members WHERE group_id = ? AND user_id = ?');
$in->execute([$id, $uid]);
$isMember = (int)$in->fetchColumn() > 0;

$msg = $_SESSION['flash_ok'] ?? '';
$err = $_SESSION['flash_err'] ?? '';
unset($_SESSION['flash_ok'], $_SESSION['flash_err']);
function back($id, $text, $type = 'flash_ok') { $_SESSION[$type] = $text; header('Location: group.php?id=' . $id); exit; }

$subjects = $pdo->query('SELECT id, code, name FROM subjects ORDER BY name')->fetchAll();
$subjectIds = array_map('intval', array_column($subjects, 'id'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'join') {
        if ($isMember) back($id, 'You are already in this group.', 'flash_err');
        if ($memberCount >= (int)$g['max_members']) back($id, 'This group is full.', 'flash_err');
        $pdo->prepare('INSERT INTO group_members (group_id, user_id) VALUES (?,?)')->execute([$id, $uid]);
        back($id, 'You joined the group.');
    }
    if ($action === 'leave') {
        if ($isOwner) back($id, 'The owner cannot leave. Delete the group instead.', 'flash_err');
        $pdo->prepare('DELETE FROM group_members WHERE group_id = ? AND user_id = ?')->execute([$id, $uid]);
        back($id, 'You left the group.');
    }
    if ($action === 'update_group' && $isOwner) {
        $name = trim($_POST['name'] ?? ''); $desc = trim($_POST['description'] ?? '');
        $sub = (int)($_POST['subject_id'] ?? 0); $max = (int)($_POST['max_members'] ?? 0);
        if (mb_strlen($name) < 3 || mb_strlen($name) > 120) back($id, 'Group name must be 3 to 120 characters.', 'flash_err');
        if (mb_strlen($desc) > 1000) back($id, 'Description is too long.', 'flash_err');
        if ($sub !== 0 && !in_array($sub, $subjectIds, true)) back($id, 'Invalid subject.', 'flash_err');
        if ($max < max(2, $memberCount) || $max > 100) back($id, 'Maximum members must be between ' . max(2, $memberCount) . ' and 100.', 'flash_err');
        $pdo->prepare('UPDATE study_groups SET name=?, description=?, subject_id=?, max_members=? WHERE id=?')->execute([$name, $desc, $sub ?: null, $max, $id]);
        back($id, 'Group updated.');
    }
    if ($action === 'remove_member' && $isOwner) {
        $mid = (int)($_POST['user_id'] ?? 0);
        if ($mid === $uid) back($id, 'You cannot remove yourself.', 'flash_err');
        $pdo->prepare('DELETE FROM group_members WHERE group_id = ? AND user_id = ?')->execute([$id, $mid]);
        back($id, 'Member removed.');
    }
    if ($action === 'delete_group' && ($isOwner || $isAdmin)) {
        $pdo->prepare('DELETE FROM study_groups WHERE id = ?')->execute([$id]);
        $_SESSION['flash_ok'] = 'Group deleted.';
        header('Location: groups.php'); exit;
    }
    back($id, 'That action is not allowed.', 'flash_err');
}

$members = $pdo->prepare('SELECT u.id, u.full_name, u.student_id, u.programme, gm.joined_at FROM group_members gm
                          JOIN users u ON u.id = gm.user_id WHERE gm.group_id = ? ORDER BY gm.joined_at');
$members->execute([$id]);
$members = $members->fetchAll();

$sessions = [];
if ($isMember || $isAdmin) {
    $s = $pdo->prepare("SELECT * FROM study_sessions WHERE group_id = ? AND session_date >= ? ORDER BY session_date, start_time LIMIT 20");
    $s->execute([$id, date('Y-m-d')]);
    $sessions = $s->fetchAll();
}
$edit = !empty($_GET['edit']) && $isOwner;
$full = $memberCount >= (int)$g['max_members'];

page_start($g['name'], 'student', 'groups');
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/groups.css">
<p><a href="groups.php">« Back to groups</a></p>
<?php if ($msg): ?><div class="ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="err"><?= h($err) ?></div><?php endif; ?>

<div class="box plain">
<?php if ($edit): ?>
  <h2>Edit group</h2>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="update_group"><input type="hidden" name="gid" value="<?= $id ?>">
    <div class="form-grid">
      <div>Group name<input name="name" maxlength="120" value="<?= h($g['name']) ?>"></div>
      <div>Subject<select name="subject_id"><option value="0">General</option>
        <?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)$g['subject_id'] === (int)$s['id'] ? 'selected' : '' ?>><?= h($s['code'] . ' - ' . $s['name']) ?></option><?php endforeach; ?></select></div>
      <div class="full">Description<textarea name="description" maxlength="1000"><?= h($g['description']) ?></textarea></div>
      <div>Maximum members<input type="number" name="max_members" min="2" max="100" value="<?= (int)$g['max_members'] ?>"></div>
    </div>
    <button class="btn">Save</button> <a class="btn blue" href="group.php?id=<?= $id ?>">Cancel</a>
  </form>
<?php else: ?>
  <h1 style="margin:0"><?= h($g['name']) ?></h1>
  <div class="meta" style="margin:6px 0 10px"><?php if ($g['subject_code']): ?><span class="tag"><?= h($g['subject_code']) ?></span><span><?= h($g['subject_name']) ?></span><?php endif; ?>
    <span>👥 <?= $memberCount ?> / <?= (int)$g['max_members'] ?> members</span><span>created by <?= h($g['owner_name']) ?></span><span><?= h(substr($g['created_at'], 0, 10)) ?></span></div>
  <p style="line-height:1.6"><?= $g['description'] ? nl2br(h($g['description'])) : '<span class="lead">No description.</span>' ?></p>
  <div class="sact">
    <?php if (!$isMember && !$full): ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="join"><input type="hidden" name="gid" value="<?= $id ?>"><button class="btn">Join group</button></form>
    <?php elseif (!$isMember): ?><span class="badge-bad">This group is full</span><?php endif; ?>
    <?php if ($isMember): ?><a class="btn" href="sessions.php?group=<?= $id ?>">📅 Schedule a session</a><?php endif; ?>
    <?php if ($isMember && !$isOwner): ?>
      <form method="post" onsubmit="return confirm('Leave this group?')"><?= csrf_field() ?><input type="hidden" name="action" value="leave"><input type="hidden" name="gid" value="<?= $id ?>"><button class="btn red">Leave</button></form>
    <?php endif; ?>
    <?php if ($isOwner): ?><a class="btn blue" href="?id=<?= $id ?>&edit=1">Edit group</a><?php endif; ?>
    <?php if ($isOwner || $isAdmin): ?>
      <form method="post" onsubmit="return confirm('Delete this group, its members and sessions?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete_group"><input type="hidden" name="gid" value="<?= $id ?>"><button class="btn red">Delete group</button></form>
    <?php endif; ?>
  </div>
<?php endif; ?>
</div>

<div class="box">
  <h2>Upcoming sessions</h2>
  <?php if (!$isMember && !$isAdmin): ?>
    <p class="lead" style="margin:0">Join this group to see its study sessions.</p>
  <?php else: ?>
  <div class="slist">
    <?php foreach ($sessions as $s): $d = strtotime($s['session_date']); $off = $s['status'] === 'cancelled'; ?>
    <div class="s"><div class="sdate <?= $off ? 'off' : '' ?>"><b><?= date('d', $d) ?></b><small><?= date('M', $d) ?></small></div>
      <div class="smain"><b><?= h($s['topic']) ?></b> <?= $off ? '<span class="badge-bad">cancelled</span>' : '' ?>
        <div class="meta"><span>🕒 <?= h(substr($s['start_time'], 0, 5)) ?><?= $s['end_time'] ? ' - ' . h(substr($s['end_time'], 0, 5)) : '' ?></span>
          <?php if ($s['location']): ?><span>📍 <?= h($s['location']) ?></span><?php endif; ?></div></div></div>
    <?php endforeach; ?>
    <?php if (!$sessions): ?><p class="lead" style="margin:0">No upcoming sessions.<?= $isMember ? ' <a href="sessions.php?group=' . $id . '">Schedule one</a>.' : '' ?></p><?php endif; ?>
  </div>
  <?php endif; ?>
</div>

<div class="box">
  <h2>Members (<?= $memberCount ?>)</h2>
  <div class="people">
    <?php foreach ($members as $m): ?>
    <div class="person"><div class="av"><?= h(strtoupper(mb_substr($m['full_name'], 0, 1))) ?></div>
      <div style="flex:1;min-width:0"><b><?= h($m['full_name']) ?></b> <?= (int)$m['id'] === (int)$g['owner_id'] ? '<span class="badge-ok">owner</span>' : '' ?>
        <small><?= h($m['student_id']) ?> · <?= h($m['programme']) ?></small></div>
      <?php if ($isOwner && (int)$m['id'] !== $uid): ?>
        <form method="post" onsubmit="return confirm('Remove this member?')"><?= csrf_field() ?><input type="hidden" name="action" value="remove_member"><input type="hidden" name="gid" value="<?= $id ?>"><input type="hidden" name="user_id" value="<?= (int)$m['id'] ?>"><button class="btn red" title="Remove">✕</button></form>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php page_end(); ?>
