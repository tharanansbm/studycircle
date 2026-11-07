<?php
// OWNER: Member 4 (Forum / Q&A)
// TODO:
// - Ask a question (forum_questions), list + search + filter by subject.
// - Question page with answers (forum_answers); edit / delete my own posts.
// - Optional: owner marks an accepted answer.
require_once __DIR__ . '/../includes/layout.php';
require_login();
page_start('Discussion Forum', 'student', 'forum');
?>
<h1>Discussion Forum</h1>
<p class="lead">This page is a placeholder. Replace it with your module.</p>
<div class="box"><h2>To do</h2><ul><li>Ask a question (forum_questions), list + search + filter by subject.</li><li>Question page with answers (forum_answers); edit / delete my own posts.</li><li>Optional: owner marks an accepted answer.</li></ul></div>
<?php page_end(); ?>
