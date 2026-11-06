<?php
require_once __DIR__ . '/../includes/layout.php';
require_admin();

$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'delete') {
        if ($id === (int)current_user_id()) $err = 'You cannot delete your own account.';
        else { $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]); $msg = 'User deleted.'; }
    }
    if ($action === 'update') {
        $name = trim($_POST['full_name'] ?? ''); $email = trim($_POST['email'] ?? '');
        $wa = trim($_POST['whatsapp'] ?? '');    $prog = $_POST['programme'] ?? '';
        $role = $_POST['role'] ?? 'student';
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^\+?[0-9]{9,15}$/', $wa)
            || !in_array($prog, PROGRAMMES, true) || !in_array($role, ['student','admin'], true)) {
            $err = 'Invalid data. Please check the fields.';
        } elseif ($id === (int)current_user_id() && $role !== 'admin') {
            $err = 'You cannot remove your own admin role.';
        } else {
            try {
                $pdo->prepare('UPDATE users SET full_name=?, email=?, whatsapp=?, programme=?, role=? WHERE id=?')
                    ->execute([$name, $email, $wa, $prog, $role, $id]);
                $msg = 'User updated.';
            } catch (PDOException $e) { $err = 'That email is already used.'; }
        }
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $q = $pdo->prepare('SELECT * FROM users WHERE id = ?'); $q->execute([(int)$_GET['edit']]);
    $edit = $q->fetch();
}

$search = trim($_GET['q'] ?? '');
if ($search !== '') {
    $q = $pdo->prepare('SELECT * FROM users WHERE student_id LIKE ? OR full_name LIKE ? OR email LIKE ? ORDER BY id DESC');
    $like = "%$search%"; $q->execute([$like, $like, $like]);
} else {
    $q = $pdo->query('SELECT * FROM users ORDER BY id DESC');
}
$users = $q->fetchAll();
page_start('Manage Users', 'admin', 'users');
?>
<h1>Manage Users</h1><p class="lead"><?= count($users) ?> registered users</p>
<?php if ($msg): ?><div class="ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="err"><?= h($err) ?></div><?php endif; ?>
<?php if ($edit): ?>
<div class="box plain" style="max-width:560px"><h2>Edit user: <?= h($edit['student_id']) ?></h2>
  <form method="post"><?= csrf_field() ?>
    <input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
    Full name<input name="full_name" value="<?= h($edit['full_name']) ?>">
    Email<input name="email" value="<?= h($edit['email']) ?>">
    WhatsApp<input name="whatsapp" value="<?= h($edit['whatsapp']) ?>">
    Programme<select name="programme"><?php foreach (PROGRAMMES as $p): ?>
      <option <?= $edit['programme'] === $p ? 'selected' : '' ?>><?= h($p) ?></option><?php endforeach; ?></select>
    Role<select name="role"><?php foreach (['student','admin'] as $r): ?><option <?= $edit['role'] === $r ? 'selected' : '' ?>><?= $r ?></option><?php endforeach; ?></select>
    <button class="btn">Save</button> <a class="btn blue" href="users.php">Cancel</a>
  </form></div>
<?php endif; ?>
<div class="box">
  <form class="inline" method="get"><input name="q" value="<?= h($search) ?>" placeholder="Search by ID, name or email"><button class="btn">Search</button></form>
  <div style="overflow-x:auto"><table>
    <tr><th>Student ID</th><th>Name</th><th>Email</th><th>Programme</th><th>Role</th><th>Actions</th></tr>
    <?php foreach ($users as $u): ?>
    <tr><td><?= h($u['student_id']) ?></td><td><?= h($u['full_name']) ?></td><td><?= h($u['email']) ?></td>
      <td><?= h($u['programme']) ?></td><td><span class="tag"><?= h($u['role']) ?></span></td>
      <td style="white-space:nowrap"><a class="btn blue" href="?edit=<?= (int)$u['id'] ?>">Edit</a>
        <form method="post" style="display:inline" onsubmit="return confirm('Delete this user?')">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
          <button class="btn red">Delete</button></form></td></tr>
    <?php endforeach; ?>
    <?php if (!$users): ?><tr><td colspan="6">No users found.</td></tr><?php endif; ?>
  </table></div>
</div>
<?php page_end(); ?>
