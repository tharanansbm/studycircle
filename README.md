# StudyCircle UI v2 (matches the team design)

Copy the folders into C:\xampp\htdocs\studycircle (same paths, replace when asked).
Then DELETE the old files that are no longer used: assets/css/auth.css, assets/img/mesh-bg.svg.

## How members build a page
Student pages:
    <?php
    require_once '../config/db.php';
    require_once '../includes/auth_check.php';
    requireLogin();
    $pageTitle = 'Study Materials'; $activePage = 'notes';
    // ... PHP logic (queries, forms) ...
    include '../includes/header.php';
    ?>
    <div class="page-head"><div><h1>Title</h1><p>Subtitle</p></div></div>
    ... content ...
    <?php include '../includes/footer.php'; ?>

Admin pages: same, but
    require_once '../config/db.php';  $pageTitle = '...'; $activePage = 'users';
    include '../includes/admin_header.php';  ...  include '../includes/admin_footer.php';

$activePage keys. Student: dashboard, notes, forum, groups, sessions, uploads, profile.
Admin: dashboard, users, materials, subjects, categories, forum, reviews, groups, reports.

Open /student/ui-kit.php to copy ready-made cards, filters, forum items, group and session cards.
Helpers in includes/config.php: e(), initials(), fileIcon(), timeAgo(), dbValue(), dbRows().
Always print user data with e(). Delete buttons: POST form with data-confirm="Delete this?".
