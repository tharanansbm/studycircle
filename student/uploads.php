<?php
// OWNER: Member 2 (Notes: Subjects and Upload)
// TODO:
// - Upload form: title, subject, description, file (allow PDF/DOCX/PPTX/ZIP only, limit size).
// - Save file in /uploads with a unique name; insert into materials with status = pending.
// - List my uploads with status; edit details; delete.
require_once __DIR__ . '/../includes/layout.php';
require_login();
page_start('My Uploads', 'student', 'uploads');
?>
<h1>My Uploads</h1>
<p class="lead">This page is a placeholder. Replace it with your module.</p>
<div class="box"><h2>To do</h2><ul><li>Upload form: title, subject, description, file (allow PDF/DOCX/PPTX/ZIP only, limit size).</li><li>Save file in /uploads with a unique name; insert into `materials` with status = pending.</li><li>List my uploads with status; edit details; delete.</li></ul></div>
<?php page_end(); ?>
