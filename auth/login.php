<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/icons.php';

// Already logged in -> go to the right dashboard
if (current_user_id()) {
    header('Location: ' . BASE_URL . (($_SESSION['role'] ?? '') === 'admin' ? '/admin/index.php' : '/student/dashboard.php'));
    exit;
}

$err = '';
$sid = $_COOKIE['sc_sid'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $sid = trim($_POST['student_id'] ?? '');
    $pw  = $_POST['password'] ?? '';

    if ($sid === '' || $pw === '') {
        $err = 'Please enter your Student ID and password.';
    } else {
        $q = $pdo->prepare('SELECT id, full_name, role, password_hash FROM users WHERE student_id = ?');
        $q->execute([$sid]);
        $u = $q->fetch();
        if ($u && password_verify($pw, $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = (int)$u['id'];
            $_SESSION['full_name'] = $u['full_name'];
            $_SESSION['role']      = $u['role'];
            // "Remember Me" just remembers the Student ID on this browser for 30 days
            if (!empty($_POST['remember'])) setcookie('sc_sid', $sid, time() + 60*60*24*30, '/', '', false, true);
            else setcookie('sc_sid', '', time() - 3600, '/');
            header('Location: ' . BASE_URL . ($u['role'] === 'admin' ? '/admin/index.php' : '/student/dashboard.php'));
            exit;
        }
        $err = 'Incorrect Student ID or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Student Login | NSBM StudyCircle</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@500;600&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/site.css"></head>
<body>
<header class="top">
  <a class="logo" href="<?= BASE_URL ?>/index.php"><img src="<?= BASE_URL ?>/assets/img/logo.png" alt="NSBM StudyCircle"></a>
  <a class="back" href="<?= BASE_URL ?>/index.php"><?= icon('home') ?> Back to Home</a>
</header>
<div class="auth">
  <div class="auth-left"></div>
  <div class="auth-right">
    <main class="acard">
      <div class="ahead center">
        <div class="row"><div class="av"><?= icon('user') ?></div><h1>STUDENT LOGIN</h1></div>
        <p class="sub">Welcome back! Login to continue your journey with NSBM StudyCircle.</p>
      </div>
      <?php if (!empty($_GET['registered'])): ?><div class="ok">Account created. You can log in now.</div><?php endif; ?>
      <?php if ($err): ?><div class="err"><?= h($err) ?></div><?php endif; ?>
      <form method="post" autocomplete="on"><?= csrf_field() ?>
        <label class="lbl"><?= icon('id') ?> STUDENT ID</label>
        <div class="field"><span class="fi"></span><input name="student_id" value="<?= h($sid) ?>" placeholder="Enter your student ID" autofocus></div>
        <label class="lbl"><?= icon('lock') ?> PASSWORD</label>
        <div class="field"><span class="fi"></span><input type="password" name="password" placeholder="Enter your password">
          <button type="button" class="eye" onclick="togglePw(this)" aria-label="Show password"><?= icon('eye') ?></button></div>
        <div class="row-between">
          <label><input type="checkbox" name="remember" <?= $sid !== '' && isset($_COOKIE['sc_sid']) ? 'checked' : '' ?>> Remember Me</label>
          <a href="#" title="Contact the admin to reset your password">Forgot Password?</a>
        </div>
        <button class="go"><?= icon('login') ?> LOGIN</button>
      </form>
      <div class="divider">Don't have an account?</div>
      <a class="go2" href="register.php"><?= icon('userplus') ?> REGISTER</a>
    </main>
  </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body></html>
