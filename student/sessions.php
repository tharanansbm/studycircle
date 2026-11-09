<?php
// OWNER: Team Leader (Study Sessions)
// Student page: schedule group study sessions, see upcoming and past sessions of my groups, edit / cancel / delete.
require_once __DIR__ . '/../includes/layout.php';
require_login();
date_default_timezone_set('Asia/Colombo');

$uid = (int)current_user_id();
$today = date('Y-m-d');
$msg = $_SESSION['flash_ok'] ?? '';
$err = $_SESSION['flash_err'] ?? '';
unset($_SESSION['flash_ok'], $_SESSION['flash_err']);

// Groups I belong to (a session can only be scheduled for one of these).
$gq = $pdo->prepare('SELECT g.id, g.name FROM study_groups g JOIN group_members gm ON gm.group_id = g.id WHERE gm.user_id = ? ORDER BY g.name');
$gq->execute([$uid]);
$myGroups = $gq->fetchAll();
$myGroupIds = array_map('intval', array_column($myGroups, 'id'));

function back_to($text, $type = 'flash_ok') { $_SESSION[$type] = $text; header('Location: sessions.php'); exit; }

function valid_date($d) { $x = DateTime::createFromFormat('Y-m-d', $d); return $x && $x->format('Y-m-d') === $d; }
function valid_time($t) { $x = DateTime::createFromFormat('H:i', $t); return $x && $x->format('H:i') === $t; }

// Can I change this session? Yes if I created it or I own the group.
function my_session(PDO $pdo, $sid, $uid) {
    $q = $pdo->prepare('SELECT ss.*, g.owner_id FROM study_sessions ss JOIN study_groups g ON g.id = ss.group_id WHERE ss.id = ?');
    $q->execute([$sid]);
    $row = $q->fetch();
    return ($row && ((int)$row['created_by'] === $uid || (int)$row['owner_id'] === $uid)) ? $row : null;
}

$old = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $sid = (int)($_POST['id'] ?? 0);

    if ($action === 'cancel' || $action === 'restore' || $action === 'delete') {
        $row = my_session($pdo, $sid, $uid);
        if (!$row) back_to('You cannot change that session.', 'flash_err');
        if ($action === 'delete') { $pdo->prepare('DELETE FROM study_sessions WHERE id = ?')->execute([$sid]); back_to('Session deleted.'); }
        $pdo->prepare('UPDATE study_sessions SET status = ? WHERE id = ?')->execute([$action === 'cancel' ? 'cancelled' : 'scheduled', $sid]);
        back_to($action === 'cancel' ? 'Session cancelled.' : 'Session is scheduled again.');
    }

    if ($action === 'create' || $action === 'update') {
        $old = ['id' => $sid, 'group_id' => (int)($_POST['group_id'] ?? 0), 'topic' => trim($_POST['topic'] ?? ''),
                'session_date' => trim($_POST['session_date'] ?? ''), 'start_time' => trim($_POST['start_time'] ?? ''),
                'end_time' => trim($_POST['end_time'] ?? ''), 'location' => trim($_POST['location'] ?? '')];
        $existing = $action === 'update' ? my_session($pdo, $sid, $uid) : null;

        if ($action === 'update' && !$existing) $err = 'You cannot change that session.';
        elseif (!in_array($old['group_id'], $myGroupIds, true)) $err = 'Please choose one of your groups.';
        elseif (mb_strlen($old['topic']) < 3 || mb_strlen($old['topic']) > 150) $err = 'Topic must be 3 to 150 characters.';
        elseif (!valid_date($old['session_date'])) $err = 'Please choose a valid date.';
        elseif ($old['session_date'] < $today && !($existing && $existing['session_date'] === $old['session_date'])) $err = 'The date cannot be in the past.';
        elseif (!valid_time($old['start_time'])) $err = 'Please choose a start time.';
        elseif ($old['end_time'] !== '' && (!valid_time($old['end_time']) || $old['end_time'] <= $old['start_time'])) $err = 'End time must be after the start time.';
        elseif (mb_strlen($old['location']) > 200) $err = 'Location is too long (max 200 characters).';
        else {
            $end = $old['end_time'] !== '' ? $old['end_time'] : null;
            if ($action === 'create') {
                $pdo->prepare('INSERT INTO study_sessions (group_id, created_by, topic, session_date, start_time, end_time, location) VALUES (?,?,?,?,?,?,?)')
                    ->execute([$old['group_id'], $uid, $old['topic'], $old['session_date'], $old['start_time'], $end, $old['location'] ?: null]);
                back_to('Session scheduled.');
            }
            $pdo->prepare('UPDATE study_sessions SET group_id=?, topic=?, session_date=?, start_time=?, end_time=?, location=? WHERE id=?')
                ->execute([$old['group_id'], $old['topic'], $old['session_date'], $old['start_time'], $end, $old['location'] ?: null, $sid]);
            back_to('Session updated.');
        }
    }
}

// Session being edited?
$edit = null;
$editId = $old['id'] ?? (int)($_GET['edit'] ?? 0);
if ($editId > 0) $edit = my_session($pdo, $editId, $uid);
$form = $old ?? ($edit ? ['group_id' => (int)$edit['group_id'], 'topic' => $edit['topic'], 'session_date' => $edit['session_date'],
                          'start_time' => substr($edit['start_time'], 0, 5), 'end_time' => $edit['end_time'] ? substr($edit['end_time'], 0, 5) : '',
                          'location' => (string)$edit['location']]
                       : ['group_id' => (int)($_GET['group'] ?? 0), 'topic' => '', 'session_date' => '', 'start_time' => '', 'end_time' => '', 'location' => '']);

$base = 'SELECT ss.*, g.name AS group_name, g.owner_id FROM study_sessions ss
         JOIN study_groups g ON g.id = ss.group_id JOIN group_members gm ON gm.group_id = g.id AND gm.user_id = ?';
$u = $pdo->prepare($base . ' WHERE ss.session_date >= ? ORDER BY ss.session_date, ss.start_time');
$u->execute([$uid, $today]);
$upcoming = $u->fetchAll();
$p = $pdo->prepare($base . ' WHERE ss.session_date < ? ORDER BY ss.session_date DESC, ss.start_time DESC LIMIT 15');
$p->execute([$uid, $today]);
$past = $p->fetchAll();

function session_row($s, $uid, $canEdit) {
    $d = strtotime($s['session_date']); $off = $s['status'] === 'cancelled';
    echo '<div class="s"><div class="sdate ' . ($off ? 'off' : '') . '"><b>' . date('d', $d) . '</b><small>' . date('M Y', $d) . '</small></div>';
    echo '<div class="smain"><b>' . h($s['topic']) . '</b> ' . ($off ? '<span class="badge-bad">cancelled</span>' : '') . '<div class="meta">';
    echo '<span>👥 <a href="group.php?id=' . (int)$s['group_id'] . '">' . h($s['group_name']) . '</a></span>';
    echo '<span>🕒 ' . h(substr($s['start_time'], 0, 5)) . ($s['end_time'] ? ' - ' . h(substr($s['end_time'], 0, 5)) : '') . '</span>';
    if ($s['location']) echo '<span>📍 ' . h($s['location']) . '</span>';
    echo '</div></div>';
    if ($canEdit && ((int)$s['created_by'] === $uid || (int)$s['owner_id'] === $uid)) {
        echo '<div class="sact"><a class="btn blue" href="?edit=' . (int)$s['id'] . '">Edit</a>';
        $f = '<form method="post"%s>' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$s['id'] . '"><input type="hidden" name="action" value="%s"><button class="btn %s">%s</button></form>';
        echo $off ? sprintf($f, '', 'restore', '', 'Restore') : sprintf($f, ' onsubmit="return confirm(\'Cancel this session?\')"', 'cancel', 'blue', 'Cancel');
        echo sprintf($f, ' onsubmit="return confirm(\'Delete this session?\')"', 'delete', 'red', 'Delete');
        echo '</div>';
    }
    echo '</div>';
}

page_start('Study Sessions', 'student', 'sessions');
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/groups.css">
<h1>Study Sessions</h1><p class="lead">Plan study sessions with the groups you belong to.</p>
<?php if ($msg): ?><div class="ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="err"><?= h($err) ?></div><?php endif; ?>

<div class="box plain">
  <h2><?= $edit ? 'Edit session' : 'Schedule a session' ?></h2>
  <?php if (!$myGroups): ?>
    <p class="lead" style="margin:0">You are not in any group yet. <a href="groups.php">Join or create a group</a> first.</p>
  <?php else: ?>
  <form method="post"><?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>"><input type="hidden" name="id" value="<?= $edit ? (int)$edit['id'] : 0 ?>">
    <div class="form-grid">
      <div>Group<select name="group_id"><option value="0">Select group</option>
        <?php foreach ($myGroups as $g): ?><option value="<?= (int)$g['id'] ?>" <?= (int)$form['group_id'] === (int)$g['id'] ? 'selected' : '' ?>><?= h($g['name']) ?></option><?php endforeach; ?></select></div>
      <div>Topic<input name="topic" maxlength="150" value="<?= h($form['topic']) ?>" placeholder="e.g. PHP sessions revision"></div>
      <div>Date<input type="date" name="session_date" min="<?= h($today) ?>" value="<?= h($form['session_date']) ?>"></div>
      <div>Start time<input type="time" name="start_time" value="<?= h($form['start_time']) ?>"></div>
      <div>End time (optional)<input type="time" name="end_time" value="<?= h($form['end_time']) ?>"></div>
      <div>Location or meeting link (optional)<input name="location" maxlength="200" value="<?= h($form['location']) ?>" placeholder="Library room 3 / Zoom link"></div>
    </div>
    <button class="btn"><?= $edit ? 'Save changes' : 'Schedule session' ?></button>
    <?php if ($edit): ?><a class="btn blue" href="sessions.php">Cancel</a><?php endif; ?>
  </form>
  <?php endif; ?>
</div>

<div class="box"><h2>Upcoming sessions (<?= count($upcoming) ?>)</h2><div class="slist">
  <?php foreach ($upcoming as $s) session_row($s, $uid, true); ?>
  <?php if (!$upcoming): ?><p class="lead" style="margin:0">No upcoming sessions.</p><?php endif; ?>
</div></div>

<?php if ($past): ?>
<div class="box"><h2>Past sessions</h2><div class="slist">
  <?php foreach ($past as $s) session_row($s, $uid, false); ?>
</div></div>
<?php endif; ?>
<?php page_end(); ?>
