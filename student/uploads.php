<?php
// OWNER: Member 2 (Notes: Subjects and Upload)
// Student page: upload a study material, then edit / delete my own uploads.
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/upload.php';
require_login();

$uid = (int)current_user_id();
$msg = $_SESSION['flash_ok'] ?? '';
$err = $_SESSION['flash_err'] ?? '';
unset($_SESSION['flash_ok'], $_SESSION['flash_err']);

$subjects = $pdo->query('SELECT id, code, name FROM subjects ORDER BY name')->fetchAll();
$subjectIds = array_map('intval', array_column($subjects, 'id'));

function back_with($text, $type = 'flash_ok') {
    $_SESSION[$type] = $text;
    header('Location: uploads.php');
    exit;
}

$old = null;   // values to show again in the form when validation fails

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'delete') {
        $q = $pdo->prepare('SELECT file_path FROM materials WHERE id = ? AND uploader_id = ?');
        $q->execute([$id, $uid]);
        $row = $q->fetch();
        if (!$row) back_with('Material not found.', 'flash_err');
        $pdo->prepare('DELETE FROM materials WHERE id = ? AND uploader_id = ?')->execute([$id, $uid]);
        delete_material_file($row['file_path']);
        back_with('Material deleted.');
    }

    if ($action === 'create' || $action === 'update') {
        $title = trim($_POST['title'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $subjectId = (int)($_POST['subject_id'] ?? 0);
        $old = ['id' => $id, 'title' => $title, 'description' => $desc, 'subject_id' => $subjectId];

        $hasFile = isset($_FILES['file']) && $_FILES['file']['error'] !== UPLOAD_ERR_NO_FILE;
        $problems = [];
        if (mb_strlen($title) < 3 || mb_strlen($title) > 150) $problems[] = 'Title must be 3 to 150 characters.';
        if (mb_strlen($desc) > 2000) $problems[] = 'Description is too long (max 2000 characters).';
        if (!in_array($subjectId, $subjectIds, true)) $problems[] = 'Please select a subject.';
        if ($action === 'create' && !$hasFile) $problems[] = 'Please choose a file to upload.';

        $file = null;
        if (!$problems && $hasFile) {
            [$ok, $res] = save_material_file($_FILES['file']);
            if ($ok) $file = $res; else $problems[] = $res;
        }

        if (!$problems) {
            if ($action === 'create') {
                $pdo->prepare('INSERT INTO materials (subject_id, uploader_id, title, description, file_path, original_name, file_type, file_size)
                               VALUES (?,?,?,?,?,?,?,?)')
                    ->execute([$subjectId, $uid, $title, $desc, $file['file_path'], $file['original_name'], $file['file_type'], $file['file_size']]);
                back_with('Uploaded successfully. It will be visible to everyone after an admin approves it.');
            }
            // update
            $q = $pdo->prepare('SELECT file_path FROM materials WHERE id = ? AND uploader_id = ?');
            $q->execute([$id, $uid]);
            $row = $q->fetch();
            if (!$row) back_with('Material not found.', 'flash_err');
            if ($file) {
                $pdo->prepare("UPDATE materials SET subject_id=?, title=?, description=?, file_path=?, original_name=?, file_type=?, file_size=?,
                               status='pending', reject_reason=NULL WHERE id=? AND uploader_id=?")
                    ->execute([$subjectId, $title, $desc, $file['file_path'], $file['original_name'], $file['file_type'], $file['file_size'], $id, $uid]);
                delete_material_file($row['file_path']);
            } else {
                $pdo->prepare("UPDATE materials SET subject_id=?, title=?, description=?, status='pending', reject_reason=NULL
                               WHERE id=? AND uploader_id=?")
                    ->execute([$subjectId, $title, $desc, $id, $uid]);
            }
            back_with('Material updated. It was sent for approval again.');
        }
        $err = implode(' ', $problems);
    }
}

// Which material is being edited?
$edit = null;
$editId = $old['id'] ?? (int)($_GET['edit'] ?? 0);
if ($editId > 0) {
    $q = $pdo->prepare('SELECT * FROM materials WHERE id = ? AND uploader_id = ?');
    $q->execute([$editId, $uid]);
    $edit = $q->fetch() ?: null;
}
$form = $old ?? ($edit ? ['title' => $edit['title'], 'description' => $edit['description'], 'subject_id' => (int)$edit['subject_id']]
                       : ['title' => '', 'description' => '', 'subject_id' => 0]);

$q = $pdo->prepare('SELECT m.*, s.code AS subject_code FROM materials m JOIN subjects s ON s.id = m.subject_id
                    WHERE m.uploader_id = ? ORDER BY m.created_at DESC');
$q->execute([$uid]);
$mine = $q->fetchAll();

page_start('My Uploads', 'student', 'uploads');
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/uploads.css">
<h1>My Uploads</h1>
<p class="lead">Share lecture notes and study materials with other students.</p>
<?php if ($msg): ?><div class="ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="err"><?= h($err) ?></div><?php endif; ?>

<div class="box plain">
  <h2><?= $edit ? 'Edit material' : 'Upload a new material' ?></h2>
  <?php if (!$subjects): ?>
    <p class="note">There are no subjects yet. Ask an admin to add subjects first.</p>
  <?php else: ?>
  <form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">
    <input type="hidden" name="id" value="<?= $edit ? (int)$edit['id'] : 0 ?>">
    <div class="form-grid">
      <div>Title<input name="title" maxlength="150" value="<?= h($form['title']) ?>" placeholder="e.g. WAD Lecture 5 - PHP Sessions"></div>
      <div>Subject<select name="subject_id"><option value="0">Select subject</option>
        <?php foreach ($subjects as $s): ?>
          <option value="<?= (int)$s['id'] ?>" <?= (int)$form['subject_id'] === (int)$s['id'] ? 'selected' : '' ?>><?= h($s['code'] . ' - ' . $s['name']) ?></option>
        <?php endforeach; ?></select></div>
      <div class="full">Description<textarea name="description" maxlength="2000" placeholder="What is in this file?"><?= h($form['description']) ?></textarea></div>
      <div class="full"><?= $edit ? 'Replace file (optional)' : 'File' ?>
        <input type="file" name="file" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.zip">
        <p class="note">Allowed: <?= h(implode(', ', UPLOAD_ALLOWED)) ?>. Maximum <?= h(upload_human_size(UPLOAD_MAX_BYTES)) ?>.
          <?php if ($edit): ?>Edited materials go back to pending approval.<?php endif; ?></p></div>
    </div>
    <button class="btn"><?= $edit ? 'Save changes' : 'Upload' ?></button>
    <?php if ($edit): ?><a class="btn blue" href="uploads.php">Cancel</a><?php endif; ?>
  </form>
  <?php endif; ?>
</div>

<div class="box">
  <h2>My materials (<?= count($mine) ?>)</h2>
  <div style="overflow-x:auto"><table>
    <tr><th>Title</th><th>Subject</th><th>File</th><th>Status</th><th>Downloads</th><th>Uploaded</th><th>Actions</th></tr>
    <?php foreach ($mine as $m): ?>
    <tr>
      <td><?= h($m['title']) ?></td>
      <td><span class="tag"><?= h($m['subject_code']) ?></span></td>
      <td><?= h(strtoupper($m['file_type'])) ?> · <?= h(upload_human_size($m['file_size'])) ?></td>
      <td><span class="st st-<?= h($m['status']) ?>"><?= h($m['status']) ?></span>
        <?php if ($m['status'] === 'rejected' && $m['reject_reason']): ?><br><small><?= h($m['reject_reason']) ?></small><?php endif; ?></td>
      <td><?= (int)$m['download_count'] ?></td>
      <td><?= h(substr($m['created_at'], 0, 10)) ?></td>
      <td style="white-space:nowrap"><a class="btn blue" href="?edit=<?= (int)$m['id'] ?>">Edit</a>
        <form method="post" style="display:inline" onsubmit="return confirm('Delete this material?')"><?= csrf_field() ?>
          <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
          <button class="btn red">Delete</button></form></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$mine): ?><tr><td colspan="7">You have not uploaded anything yet.</td></tr><?php endif; ?>
  </table></div>
</div>
<?php page_end(); ?>
