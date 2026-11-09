<?php
// Shared page layout (UI/UX polish by Member 7). Usage in any page:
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

// Number of materials waiting for approval (0 if the table is not there yet).
function pending_count() {
    global $pdo;
    try { return (int)$pdo->query("SELECT COUNT(*) FROM materials WHERE status='pending'")->fetchColumn(); }
    catch (Throwable $e) { return 0; }
}

function page_start($title, $role = 'student', $active = '') {
    $name = $_SESSION['full_name'] ?? 'User';
    $initials = strtoupper(mb_substr($name, 0, 1));
    ?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($title) ?> | NSBM StudyCircle</title>
<link rel="icon" href="<?= BASE_URL ?>/assets/img/logo.png">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/app.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/polish.css"></head>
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
    <form class="search" method="get" action="<?= BASE_URL . ($role === 'admin' ? '/admin/materials.php' : '/student/materials.php') ?>">
      <span>🔍</span><input name="q" value="<?= h($_GET['q'] ?? '') ?>" placeholder="<?= $role === 'admin' ? 'Search materials…' : 'Search study materials…' ?>" aria-label="Search"></form>
    <div class="grow"></div>
    <?php if ($role === 'admin'): $pend = pending_count(); ?>
      <a class="bell" href="<?= BASE_URL ?>/admin/materials.php?status=pending" title="Pending approvals">🔔<?php if ($pend > 0): ?><b class="dot"><?= $pend > 99 ? '99+' : $pend ?></b><?php endif; ?></a>
    <?php endif; ?>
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
