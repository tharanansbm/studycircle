<?php
// OWNER: Member 7 (UI/UX and Hosting)
// Admin page: system status. Use it after deploying to check that the server is set up correctly.
require_once __DIR__ . '/../includes/layout.php';
require_admin();

function to_bytes($v) {
    $v = trim((string)$v); if ($v === '') return 0;
    $n = (float)$v; $u = strtolower(substr($v, -1));
    if ($u === 'g') $n *= 1073741824; elseif ($u === 'm') $n *= 1048576; elseif ($u === 'k') $n *= 1024;
    return (int)$n;
}

$uploadDir = __DIR__ . '/../uploads';
$maxUpload = to_bytes(ini_get('upload_max_filesize'));
$maxPost = to_bytes(ini_get('post_max_size'));
$dbVersion = '';
try { $dbVersion = (string)$pdo->query('SELECT VERSION()')->fetchColumn(); } catch (PDOException $e) { $dbVersion = 'unknown'; }

// [label, value shown, status: ok / warn / bad, hint]
$checks = [
    ['PHP version', PHP_VERSION, version_compare(PHP_VERSION, '8.0.0', '>=') ? 'ok' : 'warn', 'PHP 8.0 or newer is recommended.'],
    ['Database server', $dbVersion, 'ok', 'Connected using config/db.php.'],
    ['PDO MySQL extension', extension_loaded('pdo_mysql') ? 'loaded' : 'missing', extension_loaded('pdo_mysql') ? 'ok' : 'bad', 'Needed for every database query.'],
    ['mbstring extension', extension_loaded('mbstring') ? 'loaded' : 'missing', extension_loaded('mbstring') ? 'ok' : 'bad', 'Needed for text length checks.'],
    ['uploads folder exists', is_dir($uploadDir) ? 'yes' : 'no', is_dir($uploadDir) ? 'ok' : 'bad', 'Create a folder named uploads next to index.php.'],
    ['uploads folder writable', is_writable($uploadDir) ? 'yes' : 'no', is_writable($uploadDir) ? 'ok' : 'bad', 'On hosting, set the folder permission to 755 (or 775 / 777 if uploads fail).'],
    ['upload_max_filesize', ini_get('upload_max_filesize'), $maxUpload >= 10 * 1048576 ? 'ok' : 'warn', 'The app allows 10 MB. XAMPP default is 2 MB: raise it in php.ini.'],
    ['post_max_size', ini_get('post_max_size'), $maxPost >= 10 * 1048576 ? 'ok' : 'warn', 'Should be at least as big as upload_max_filesize.'],
    ['HTTPS', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'on' : 'off', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'ok' : 'warn', 'The live site should use https://.'],
    ['BASE_URL', BASE_URL === '' ? '(empty = site root)' : BASE_URL, 'ok', 'XAMPP: /studycircle   Hosting root: empty.'],
];

$tables = ['users', 'subjects', 'materials', 'material_ratings', 'material_comments', 'forum_questions', 'forum_answers', 'study_groups', 'group_members', 'study_sessions'];
$tableRows = [];
foreach ($tables as $t) {
    try { $n = (int)$pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn(); $tableRows[] = [$t, $n, true]; }
    catch (PDOException $e) { $tableRows[] = [$t, 0, false]; }
}
$missing = count(array_filter($tableRows, fn($r) => !$r[2]));

page_start('System Status', 'admin', 'settings');
?>
<style>
.pill-ok,.pill-warn,.pill-bad{display:inline-block;padding:2px 10px;border-radius:12px;font-size:.78rem;font-weight:700}
.pill-ok{background:#e6f6e7;color:#176b1c}.pill-warn{background:#fff4d6;color:#8a6100}.pill-bad{background:#fde8e8;color:#a11}
</style>
<h1>System Status</h1><p class="lead">Check these after every deployment, before you record the demo video.</p>
<?php if ($missing): ?><div class="err"><?= $missing ?> table<?= $missing === 1 ? ' is' : 's are' ?> missing. Import database/02_core_tables.sql.</div><?php endif; ?>

<div class="box"><h2>Server</h2><div style="overflow-x:auto"><table>
  <tr><th>Check</th><th>Value</th><th>Status</th><th>Note</th></tr>
  <?php foreach ($checks as [$label, $value, $status, $hint]): ?>
  <tr><td><?= h($label) ?></td><td><?= h($value) ?></td><td><span class="pill-<?= $status ?>"><?= $status === 'ok' ? 'OK' : ($status === 'warn' ? 'Check' : 'Problem') ?></span></td><td><small><?= h($hint) ?></small></td></tr>
  <?php endforeach; ?>
</table></div></div>

<div class="box"><h2>Database tables</h2><div style="overflow-x:auto"><table>
  <tr><th>Table</th><th>Rows</th><th>Status</th></tr>
  <?php foreach ($tableRows as [$t, $n, $ok]): ?>
  <tr><td><code><?= h($t) ?></code></td><td><?= $ok ? $n : '-' ?></td><td><span class="pill-<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? 'OK' : 'Missing' ?></span></td></tr>
  <?php endforeach; ?>
</table></div></div>
<?php page_end(); ?>
