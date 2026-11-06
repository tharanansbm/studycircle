<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/icons.php';
$in = (bool) current_user_id();
$dash = ($_SESSION['role'] ?? '') === 'admin' ? '/admin/index.php' : '/student/dashboard.php';
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>NSBM StudyCircle</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@500;600&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/site.css"></head>
<body>
<header class="top">
  <a class="logo" href="<?= BASE_URL ?>/index.php"><img src="<?= BASE_URL ?>/assets/img/logo.png" alt="NSBM StudyCircle"></a>
  <nav>
    <a class="on" href="#top"><?= icon('home') ?> Home</a>
    <a href="#about"><?= icon('info') ?> About</a>
    <a href="#features"><?= icon('spark') ?> Features</a>
    <a href="#contact"><?= icon('mail') ?> Contact</a>
  </nav>
  <div class="acts">
    <?php if ($in): ?>
      <a class="pill fill" href="<?= BASE_URL . $dash ?>"><?= icon('user') ?> Dashboard</a>
    <?php else: ?>
      <a class="pill line" href="<?= BASE_URL ?>/auth/login.php"><?= icon('user') ?> Login</a>
      <a class="pill fill" href="<?= BASE_URL ?>/auth/register.php"><?= icon('userplus') ?> Register</a>
    <?php endif; ?>
  </div>
</header>

<section class="hero" id="top">
  <div class="hero-text">
    <span class="badge"><?= icon('cap') ?> NSBM Student Portal</span>
    <h1>Welcome to<br>NSBM <span>StudyCircle</span></h1>
    <div class="script">Learn &bull; Grow &bull; Lead</div>
    <p class="lead">Your learning journey, our priority. Connect, learn and grow together with NSBM StudyCircle.</p>
    <div class="btns">
      <a class="pill fill" href="<?= BASE_URL ?>/auth/register.php"><?= icon('rocket') ?> Get Started <?= icon('arrow') ?></a>
      <a class="pill out" href="https://www.youtube.com" target="_blank"><?= icon('play') ?> Watch Video</a>
    </div>
  </div>
  <div class="hero-img"><div class="photo"></div><span class="dots a"></span><span class="dots b"></span></div>
</section>

<section class="cards" id="features">
  <a class="card-f" href="<?= BASE_URL ?>/auth/login.php"><div class="ico"><?= icon('cap') ?></div>
    <div><b>Student Access</b><small>Login and manage your student activities</small><i></i></div></a>

  <a class="card-f" href="<?= BASE_URL ?>/student/materials.php"><div class="ico"><?= icon('book') ?></div>
    <div><b>Study Resources</b><small>Access valuable study materials</small><i></i></div></a>

  <a class="card-f" href="<?= BASE_URL ?>/student/groups.php"><div class="ico"><?= icon('users') ?></div>
    <div><b>Community</b><small>Be a part of NSBM community</small><i></i></div></a>

  <a class="card-f" href="<?= BASE_URL ?>/student/sessions.php"><div class="ico"><?= icon('trophy') ?></div>
    <div><b>Build Your Career</b><small>Take the next step towards a brighter future</small><i></i></div></a>

</section>

<section class="sec alt" id="about">
  <h2>About StudyCircle</h2>
  <p>NSBM StudyCircle is a student platform for sharing notes and study materials, joining discussions, forming study groups and scheduling study sessions &mdash; all in one place.</p>
</section>
<section class="sec" id="contact">
  <h2>Contact</h2>
  <p>Questions or feedback? Reach the StudyCircle team through your NSBM student email or visit the NSBM Green University campus.</p>
</section>

<footer class="foot">
  <span>&copy; <?= date('Y') ?> NSBM StudyCircle. All Rights Reserved.</span>
  <span class="script">Learn &bull; Grow &bull; Lead</span>
</footer>
</body></html>
