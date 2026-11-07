<?php
// OWNER: Team Leader (Study Sessions)
// TODO:
// - Schedule a session for a group (date, time, topic, location / link); list upcoming; edit / cancel.
require_once __DIR__ . '/../includes/layout.php';
require_login();
page_start('Study Sessions', 'student', 'sessions');
?>
<h1>Study Sessions</h1>
<p class="lead">This page is a placeholder. Replace it with your module.</p>
<div class="box"><h2>To do</h2><ul><li>Schedule a session for a group (date, time, topic, location / link); list upcoming; edit / cancel.</li></ul></div>
<?php page_end(); ?>
