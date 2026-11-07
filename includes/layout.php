<?php
// Shared page layout. Usage in any page:
//   require_once __DIR__ . '/../includes/layout.php';
//   page_start('Study Materials', 'student', 'materials');   // role: student | admin
//   ... your HTML ...
//   page_end();
require_once __DIR__ . '/auth.php';

function nav_items($role) {
    if ($role === 'admin') return [
        'dashboard' => ['🏠','Admin Dashboard','/admin/index.php'],
        'users'     => ['👤','Users','/admin/users.php'],
        'subjects'  => ['🏷️','Subjects','/admin/subjects.php'],
        'materials' => ['📄','Materials','/admin/materials.php'],
        'comments'  => ['⭐','Comments','/admin/comments.php'],
        'forum'     => ['💬','Forum','/admin/forum.php'],
        'groups'    => ['👥','Groups','/admin/groups.php'],
        'sessions'  => ['📅','Sessions','/admin/sessions.php'],
        'reports'   => ['📊','Reports','/admin/reports.php'],
        'settings'  => ['⚙️','Settings','/admin/settings.php'],
    ];
    return [
        'dashboard' => ['🏠','Dashboard','/student/dashboard.php'],
        'materials' => ['📄','Study Materials','/student/materials.php'],
        'forum'     => ['💬','Discussion Forum','/student/forum.php'],
        'groups'    => ['👥','Study Groups','/student/groups.php'],
        'sessions'  => ['📅','Study Sessions','/student/sessions.php'],
        'uploads'   => ['⬆️','My Uploads','/student/uploads.php'],
        'profile'   => ['👤','Profile','/student/profile.php'],
    ];
}

function page_start($title, $role = 'student', $active = '') {
    $name = $_SESSION['full_name'] ?? 'User';
    $initials = strtoupper(mb_substr($name, 0, 1));
    ?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($title) ?> | NSBM StudyCircle</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/app.css"></head>
<body><div class="app">
<aside class="side" id="side">
  <img src="<?= BASE_URL ?>/assets/img/logo.png" alt="NSBM StudyCircle">
  <?php foreach (nav_items($role) as $key => [$icon, $label, $url]): ?>
    <a href="<?= BASE_URL . $url ?>" class="<?= $key === $active ? 'active' : '' ?>"><?= $icon ?> <?= h($label) ?></a>
  <?php endforeach; ?>
  <a href="<?= BASE_URL ?>/auth/logout.php" style="margin-top:auto">🚪 Logout</a>
</aside>
<div class="main">
  <div class="bar">
    <button class="menu-btn" onclick="toggleSide()">☰</button>
    <div class="search">🔍 Search…</div><div class="grow"></div>
    <span class="bell">🔔</span>
    <div class="user"><div class="avatar"><?= h($initials) ?></div>
      <div><b><?= h($name) ?></b><small><?= h(ucfirst($_SESSION['role'] ?? 'student')) ?></small></div></div>
  </div>
  <div class="content">
<?php }

function page_end() { ?>
  </div></div></div>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body></html>
<?php }
