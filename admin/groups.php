<?php
// OWNER: Team Leader (Study Groups)
// Admin page: list, edit and delete all study groups.
require_once __DIR__ . '/../includes/layout.php';
require_admin();

$msg = $_SESSION['flash_ok'] ?? '';
$err = $_SESSION['flash_err'] ?? '';
unset($_SESSION['flash_ok'], $_SESSION['flash_err']);
$subjects = $pdo->query('SELECT id, code, name FROM subjects ORDER BY name')->fetchAll();
$subjectIds = array_map('intval', array_column($subjects, 'id'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM study_groups WHERE id = ?')->execute([$id]);
        $_SESSION['flash_ok'] = 'Group deleted.';
    } elseif ($action === 'update') {
        $name = trim($_POST['name'] ?? ''); $desc = trim($_POST['description'] ?? '');
        $sub = (int)($_POST['subject_id'] ?? 0); $max = (int)($_POST['max_members'] ?? 0);
        $c = $pdo->prepare('SELECT COUNT(*) FROM group_members WHERE group_id = ?'); $c->execute([$id]); $members = (int)$c->fetchColumn();
        if (mb_strlen($name) < 3 || mb_strlen($name) > 120 || mb_strlen($desc) > 1000 || ($sub !== 0 && !in_array($sub, $subjectIds, true)) || $max < max(2, $members) || $max > 100) {
            $_SESSION['flash_err'] = 'Invalid data. Name 3-120 characters; maximum members must be at least the current member count.';
        } else {
            $pdo->prepare('UPDATE study_groups SET name=?, description=?, subject_id=?, max_members=? WHERE id=?')->execute([$name, $desc, $sub ?: null, $max, $id]);
            $_SESSION['flash_ok'] = 'Group updated.';
        }
    }
    header('Location: groups.php'); exit;
}

$edit = null;
if (isset($_GET['edit'])) { $q = $pdo->prepare('SELECT * FROM study_groups WHERE id = ?'); $q->execute([(int)$_GET['edit']]); $edit = $q->fetch() ?: null; }

$search = trim($_GET['q'] ?? '');
$st = $pdo->prepare('SELECT g.*, s.code AS subject_code, u.full_name AS owner_name,
        (SELECT COUNT(*) FROM group_members gm WHERE gm.group_id = g.id) AS members,
        (SELECT COUNT(*) FROM study_sessions ss WHERE ss.group_id = g.id) AS sessions
    FROM study_groups g LEFT JOIN subjects s ON s.id = g.subject_id JOIN users u ON u.id = g.owner_id
    WHERE g.name LIKE ? OR u.full_name LIKE ? ORDER BY g.created_at DESC');
$st->execute(["%$search%", "%$search%"]);
$groups = $st->fetchAll();

page_start('Manage Groups', 'admin', 'groups');
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/groups.css">
<h1>Manage Groups</h1><p class="lead"><?= count($groups) ?> study groups</p>
<?php if ($msg): ?><div class="ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="err"><?= h($err) ?></div><?php endif; ?>

<?php if ($edit): ?>
<div class="box plain" style="max-width:640px"><h2>Edit group</h2>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
    Name<input name="name" maxlength="120" value="<?= h($edit['name']) ?>">
    Subject<select name="subject_id"><option value="0">General</option>
      <?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)$edit['subject_id'] === (int)$s['id'] ? 'selected' : '' ?>><?= h($s['code'] . ' - ' . $s['name']) ?></option><?php endforeach; ?></select>
    Description<textarea name="description" maxlength="1000"><?= h($edit['description']) ?></textarea>
    Maximum members<input type="number" name="max_members" min="2" max="100" value="<?= (int)$edit['max_members'] ?>">
    <button class="btn">Save</button> <a class="btn blue" href="groups.php">Cancel</a></form></div>
<?php endif; ?>

<div class="box">
  <form class="inline" method="get"><input name="q" value="<?= h($search) ?>" placeholder="Search group or owner"><button class="btn">Search</button></form>
  <div style="overflow-x:auto"><table>
    <tr><th>Group</th><th>Subject</th><th>Owner</th><th>Members</th><th>Sessions</th><th>Created</th><th>Actions</th></tr>
    <?php foreach ($groups as $g): ?>
    <tr><td><a href="../student/group.php?id=<?= (int)$g['id'] ?>"><?= h($g['name']) ?></a></td>
      <td><?= $g['subject_code'] ? '<span class="tag">' . h($g['subject_code']) . '</span>' : '-' ?></td>
      <td><?= h($g['owner_name']) ?></td><td><?= (int)$g['members'] ?> / <?= (int)$g['max_members'] ?></td><td><?= (int)$g['sessions'] ?></td>
      <td><?= h(substr($g['created_at'], 0, 10)) ?></td>
      <td style="white-space:nowrap"><a class="btn blue" href="?edit=<?= (int)$g['id'] ?>">Edit</a>
        <form method="post" style="display:inline" onsubmit="return confirm('Delete this group with its members and sessions?')"><?= csrf_field() ?>
          <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>"><button class="btn red">Delete</button></form></td></tr>
    <?php endforeach; ?>
    <?php if (!$groups): ?><tr><td colspan="7">No groups found.</td></tr><?php endif; ?>
  </table></div>
</div>
<?php page_end(); ?>
