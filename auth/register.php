<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/icons.php';

$programmes = PROGRAMMES;
$errors = []; $old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old = array_map('trim', $_POST);
    $sid = $old['student_id'] ?? ''; $name = $old['full_name'] ?? '';
    $dob = $old['dob'] ?? '';        $email = $old['email'] ?? '';
    $wa  = $old['whatsapp'] ?? '';   $prog = $old['programme'] ?? '';
    $pw  = $_POST['password'] ?? '';

    if ($sid === '' || $name === '' || $dob === '' || $email === '' || $wa === '' || $prog === '' || $pw === '')
        $errors[] = 'All fields are required.';
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
    if ($wa !== '' && !preg_match('/^\+?[0-9]{9,15}$/', $wa)) $errors[] = 'Invalid WhatsApp number.';
    if ($pw !== '' && strlen($pw) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($prog !== '' && !in_array($prog, $programmes, true)) $errors[] = 'Invalid programme.';

    if (!$errors) {
        $q = $pdo->prepare('SELECT 1 FROM users WHERE student_id = ? OR email = ?');
        $q->execute([$sid, $email]);
        if ($q->fetch()) $errors[] = 'Student ID or email is already registered.';
    }
    if (!$errors) {
        $ins = $pdo->prepare('INSERT INTO users (student_id, full_name, dob, email, whatsapp, programme, password_hash)
                              VALUES (?,?,?,?,?,?,?)');
        $ins->execute([$sid, $name, $dob, $email, $wa, $prog, password_hash($pw, PASSWORD_DEFAULT)]);
        header('Location: login.php?registered=1');
        exit;
    }
}
$v = fn($k) => h($old[$k] ?? '');
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Register | NSBM StudyCircle</title>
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
      <div class="ahead">
        <div class="av"><?= icon('user') ?></div>
        <div><h1>Student Registration Form</h1><p class="sub">Join NSBM StudyCircle and be part of the community.</p></div>
      </div>
      <?php foreach ($errors as $e): ?><div class="err"><?= h($e) ?></div><?php endforeach; ?>
      <form method="post" novalidate><?= csrf_field() ?>
        <label class="lbl">Student ID</label>
        <div class="field"><span class="fi"><?= icon('id') ?></span><input name="student_id" value="<?= $v('student_id') ?>" placeholder="Enter your student ID"></div>
        <label class="lbl">Full Name</label>
        <div class="field"><span class="fi"><?= icon('user') ?></span><input name="full_name" value="<?= $v('full_name') ?>" placeholder="Enter your full name"></div>
        <label class="lbl">Date of Birth</label>
        <div class="field"><span class="fi"><?= icon('cal') ?></span><input type="date" name="dob" value="<?= $v('dob') ?>"></div>
        <label class="lbl">Password</label>
        <div class="field"><span class="fi"><?= icon('lock') ?></span><input type="password" name="password" placeholder="Create a password (min 8 characters)">
          <button type="button" class="eye" onclick="togglePw(this)" aria-label="Show password"><?= icon('eye') ?></button></div>
        <label class="lbl">Student Email</label>
        <div class="field"><span class="fi"><?= icon('mail') ?></span><input type="email" name="email" value="<?= $v('email') ?>" placeholder="Enter your email address"></div>
        <label class="lbl">WhatsApp Number</label>
        <div class="field"><span class="fi"><?= icon('wa') ?></span><input name="whatsapp" value="<?= $v('whatsapp') ?>" placeholder="Enter your WhatsApp number"></div>
        <label class="lbl">Programme</label>
        <div class="field"><span class="fi"><?= icon('cap') ?></span>
          <select name="programme"><option value="">Select your programme</option>
            <?php foreach ($programmes as $p): ?>
              <option <?= ($old['programme'] ?? '') === $p ? 'selected' : '' ?>><?= h($p) ?></option>
            <?php endforeach; ?>
          </select></div>
        <button class="go"><?= icon('userplus') ?> CREATE ACCOUNT</button>
      </form>
      <p class="alt">Already have an account? <a href="login.php">Login here</a></p>
    </main>
  </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body></html>
