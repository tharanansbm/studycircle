<?php
// OWNER: Member 2 (Notes: Subjects and Upload)
// Admin page: add, edit and delete subjects.
require_once __DIR__ . '/../includes/layout.php';
require_admin();

$msg = $_SESSION['flash_ok'] ?? '';
$err = $_SESSION['flash_err'] ?? '';
unset($_SESSION['flash_ok'], $_SESSION['flash_err']);
$old = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'delete') {
        $used = $pdo->prepare('SELECT COUNT(*) FROM materials WHERE subject_id = ?');
        $used->execute([$id]);
        if ((int)$used->fetchColumn() > 0) {
            $_SESSION['flash_err'] = 'This subject has materials, so it cannot be deleted. Edit it instead.';
        } else {
            $pdo->prepare('DELETE FROM subjects WHERE id = ?')->execute([$id]);
            $_SESSION['flash_ok'] = 'Subject deleted.';
        }
        header('Location: subjects.php'); exit;
    }

    if ($action === 'create' || $action === 'update') {
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $old = ['id' => $id, 'code' => $code, 'name' => $name, 'description' => $desc];

        if (!preg_match('/^[A-Z0-9]{2,20}$/', $code)) $err = 'Code must be 2 to 20 letters or numbers (for example WAD).';
        elseif (mb_strlen($name) < 3 || mb_strlen($name) > 120) $err = 'Name must be 3 to 120 characters.';
        elseif (mb_strlen($desc) > 255) $err = 'Description is too long (max 255 characters).';
        else {
            try {
                if ($action === 'create') {
                    $pdo->prepare('INSERT INTO subjects (code, name, description) VALUES (?,?,?)')->execute([$code, $name, $desc]);
                    $_SESSION['flash_ok'] = 'Subject added.';
                } else {
                    $pdo->prepare('UPDATE subjects SET code=?, name=?, description=? WHERE id=?')->execute([$code, $name, $desc, $id]);
                    $_SESSION['flash_ok'] = 'Subject updated.';
                }
                header('Location: subjects.php'); exit;
            } catch (PDOException $e) {
                $err = 'That subject code is already used.';
            }
        }
    }
}

$edit = null;
$editId = $old['id'] ?? (int)($_GET['edit'] ?? 0);
if ($editId > 0) {
    $q = $pdo->prepare('SELECT * FROM subjects WHERE id = ?');
    $q->execute([$editId]);
    $edit = $q->fetch() ?: null;
}
$form = $old ?? ($edit ?: ['code' => '', 'name' => '', 'description' => '']);

$search = trim($_GET['q'] ?? '');
$sql = 'SELECT s.*, (SELECT COUNT(*) FROM materials m WHERE m.subject_id = s.id) AS material_count FROM subjects s';
$params = [];
if ($search !== '') { $sql .= ' WHERE s.code LIKE ? OR s.name LIKE ?'; $params = ["%$search%", "%$search%"]; }
$q = $pdo->prepare($sql . ' ORDER BY s.name');
$q->execute($params);
$subjects = $q->fetchAll();

page_start('Manage Subjects', 'admin', 'subjects');
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/uploads.css">
<h1>Manage Subjects</h1><p class="lead"><?= count($subjects) ?> subjects</p>
<?php if ($msg): ?><div class="ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="err"><?= h($err) ?></div><?php endif; ?>

<div class="box plain" style="max-width:640px">
  <h2><?= $edit ? 'Edit subject' : 'Add a subject' ?></h2>
  <form method="post"><?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">
    <input type="hidden" name="id" value="<?= $edit ? (int)$edit['id'] : 0 ?>">
    Code<input name="code" maxlength="20" value="<?= h($form['code']) ?>" placeholder="WAD">
    Name<input name="name" maxlength="120" value="<?= h($form['name']) ?>" placeholder="Web and Mobile Application Development">
    Description (optional)<input name="description" maxlength="255" value="<?= h($form['description']) ?>">
    <button class="btn"><?= $edit ? 'Save' : 'Add subject' ?></button>
    <?php if ($edit): ?><a class="btn blue" href="subjects.php">Cancel</a><?php endif; ?>
  </form>
</div>

<div class="box">
  <form class="inline" method="get"><input name="q" value="<?= h($search) ?>" placeholder="Search by code or name"><button class="btn">Search</button></form>
  <div style="overflow-x:auto"><table>
    <tr><th>Code</th><th>Name</th><th>Description</th><th>Materials</th><th>Actions</th></tr>
    <?php foreach ($subjects as $s): ?>
    <tr><td><span class="tag"><?= h($s['code']) ?></span></td><td><?= h($s['name']) ?></td><td><?= h($s['description']) ?></td>
      <td><?= (int)$s['material_count'] ?></td>
      <td style="white-space:nowrap"><a class="btn blue" href="?edit=<?= (int)$s['id'] ?>">Edit</a>
        <form method="post" style="display:inline" onsubmit="return confirm('Delete this subject?')"><?= csrf_field() ?>
          <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
          <button class="btn red">Delete</button></form></td></tr>
    <?php endforeach; ?>
    <?php if (!$subjects): ?><tr><td colspan="5">No subjects found.</td></tr><?php endif; ?>
  </table></div>
</div>
<?php page_end(); ?>
