<?php
// ADMIN pages:
//   require_once '../config/db.php';
//   $pageTitle = 'Manage Users'; $activePage = 'users';
//   include '../includes/admin_header.php';  ...content...  include '../includes/admin_footer.php';
require_once __DIR__ . '/auth_check.php';
requireAdmin();
include __DIR__ . '/head.php';
$activePage = $activePage ?? '';
$items = [
  'dashboard'  => ['Dashboard',            'bi-grid-1x2-fill',   'admin/dashboard.php'],
  'users'      => ['Manage Users',         'bi-people',          'admin/users.php'],
  'materials'  => ['Study Materials',      'bi-journal-check',   'admin/materials.php'],
  'subjects'   => ['Subjects',             'bi-bookmarks',       'admin/subjects.php'],
  'categories' => ['Categories',           'bi-tags',            'admin/categories.php'],
  'forum'      => ['Discussions',          'bi-chat-square-text','admin/forum.php'],
  'reviews'    => ['Reviews',              'bi-star',            'admin/reviews.php'],
  'groups'     => ['Study Groups',         'bi-collection',      'admin/groups.php'],
  'reports'    => ['Reports',              'bi-bar-chart-line',  'admin/reports.php'],
];
$homeLink   = 'admin/dashboard.php';
$roleLabel  = 'Admin';
$showSearch = false;
include __DIR__ . '/shell_start.php';
