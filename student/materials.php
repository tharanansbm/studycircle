<?php
// OWNER: Member 3 (Notes: Browse, Download, Approve)
// TODO:
// - List approved materials from materials (JOIN subjects + users).
// - Filter by subject, search by title, sort newest / most downloaded.
// - Material detail page + download handler (increase download_count).
// - Member 5 adds ratings and comments on the detail page.
require_once __DIR__ . '/../includes/layout.php';
require_login();
page_start('Study Materials', 'student', 'materials');
?>
<h1>Study Materials</h1>
<p class="lead">This page is a placeholder. Replace it with your module.</p>
<div class="box"><h2>To do</h2><ul><li>List approved materials from `materials` (JOIN subjects + users).</li><li>Filter by subject, search by title, sort newest / most downloaded.</li><li>Material detail page + download handler (increase download_count).</li><li>Member 5 adds ratings and comments on the detail page.</li></ul></div>
<?php page_end(); ?>
