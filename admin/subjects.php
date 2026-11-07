<?php
// OWNER: Member 2 (Notes: Subjects and Upload)
// TODO:
// - CRUD for subjects (code, name, description). Block delete if materials use the subject.
require_once __DIR__ . '/../includes/layout.php';
require_admin();
page_start('Manage Subjects', 'admin', 'subjects');
?>
<h1>Manage Subjects</h1>
<p class="lead">This page is a placeholder. Replace it with your module.</p>
<div class="box"><h2>To do</h2><ul><li>CRUD for `subjects` (code, name, description). Block delete if materials use the subject.</li></ul></div>
<?php page_end(); ?>
