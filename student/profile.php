<?php
require_once __DIR__ . '/../includes/layout.php';
require_login();

$msg = ''; $err = '';
$uid = (int)current_user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['full_name'] ?? ''); $email = trim($_POST['email'] ?? '');
    $wa = trim($_POST['whatsapp'] ?? '');    $prog = $_POST['programme'] ?? '';
    $new = $_POST['new_password'] ?? '';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^\+?[0-9]{9,15}$/', $wa)
        || !in_array($prog, PROGRAMMES, true)) {
        $err = 'Invalid data. Please check the fields.';
    } elseif ($new !== '' && strlen($new) < 8) {
        $err = 'New password must be at least 8 characters.';
    } else {
        try {
            $pdo->prepare('UPDATE users SET full_name=?, email=?, whatsapp=?, programme=? WHERE id=?')
                ->execute([$name, $email, $wa, $prog, $uid]);
            if ($new !== '') {
                $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')
                    ->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
            }
            $_SESSION['full_name'] = $name;
            $msg = 'Profile updated.';
        } catch (PDOException $e) { $err = 'That email is already used.'; }
    }
}

$q = $pdo->prepare('SELECT * FROM users WHERE id = ?'); $q->execute([$uid]);
$u = $q->fetch();
page_start('My Profile', 'student', 'profile');
?>
<h1>My Profile</h1><p class="lead">Update your personal details.</p>
<div class="box plain" style="max-width:560px">
  <?php if ($msg): ?><div class="ok"><?= h($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="err"><?= h($err) ?></div><?php endif; ?>
  <form method="post"><?= csrf_field() ?>
    Student ID<input value="<?= h($u['student_id']) ?>" disabled>
    Full name<input name="full_name" value="<?= h($u['full_name']) ?>">
    Email<input name="email" value="<?= h($u['email']) ?>">
    WhatsApp<input name="whatsapp" value="<?= h($u['whatsapp']) ?>">
    Programme<select name="programme"><?php foreach (PROGRAMMES as $p): ?>
      <option <?= $u['programme'] === $p ? 'selected' : '' ?>><?= h($p) ?></option><?php endforeach; ?></select>
    New password (leave empty to keep current)<input type="password" name="new_password">
    <button class="btn">Save changes</button>
  </form>
</div>
<?php page_end(); ?>
