<?php
// OWNER: Member 6 (Admin and Reports)
// Admin page: resource usage and engagement reports, with print view and CSV export.
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/report_queries.php';
require_admin();

$tabs = ['resources' => 'Resource usage', 'engagement' => 'Engagement', 'users' => 'Users'];
$tab = $_GET['tab'] ?? 'resources';
if (!isset($tabs[$tab])) $tab = 'resources';
$defs = report_queries();

// Table with a header row taken from the query column names.
function report_table(array $rows) {
    if (!$rows) { echo '<p class="lead" style="margin:0">No data yet.</p>'; return; }
    echo '<div style="overflow-x:auto"><table><tr>';
    foreach (array_keys($rows[0]) as $c) echo '<th>' . h(str_replace('_', ' ', $c)) . '</th>';
    echo '</tr>';
    foreach ($rows as $r) {
        echo '<tr>';
        foreach ($r as $v) echo '<td>' . h($v) . '</td>';
        echo '</tr>';
    }
    echo '</table></div>';
}

// Simple horizontal bar chart made with HTML and CSS (no JavaScript library needed).
function report_bars(array $rows, $labelKey, $valueKey) {
    if (!$rows) { echo '<p class="lead" style="margin:0">No data yet.</p>'; return; }
    $max = 0;
    foreach ($rows as $r) $max = max($max, (float)$r[$valueKey]);
    echo '<div class="bars">';
    foreach ($rows as $r) {
        $w = $max > 0 ? round((float)$r[$valueKey] / $max * 100) : 0;
        echo '<span>' . h($r[$labelKey]) . '</span><span class="track"><i style="width:' . $w . '%"></i></span><span class="val">' . h($r[$valueKey]) . '</span>';
    }
    echo '</div>';
}

// One report card. $chart = [labelKey, valueKey] draws bars above the table.
function report_card($pdo, $defs, $key, $chart = null) {
    $rows = run_report($pdo, $key);
    echo '<div class="box"><div class="rhead"><h2>' . h($defs[$key]['title']) . '</h2>'
       . '<a class="btn blue noprint" href="report_export.php?r=' . h($key) . '">⬇ CSV</a></div>';
    if ($chart) { report_bars($rows, $chart[0], $chart[1]); echo '<div style="height:12px"></div>'; }
    report_table($rows);
    echo '</div>';
}

page_start('Reports', 'admin', 'reports');
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/reports.css">
<div class="rhead"><div><h1 style="margin:0">Reports</h1><p class="lead" style="margin:4px 0 0">Resource usage and engagement · generated <?= date('Y-m-d H:i') ?></p></div>
  <button class="btn noprint" onclick="window.print()">🖨 Print</button></div>
<div class="tabs" style="margin-top:14px"><?php foreach ($tabs as $k => $label): ?><a class="<?= $tab === $k ? 'on' : '' ?>" href="?tab=<?= $k ?>"><?= $label ?></a><?php endforeach; ?></div>

<?php if ($tab === 'resources'): ?>
  <div class="stats">
    <div class="stat"><div class="ic">📘</div><b><?= count_of($pdo, "SELECT COUNT(*) FROM materials WHERE status='approved'") ?></b><small>Approved materials</small></div>
    <div class="stat"><div class="ic">⬇</div><b><?= number_format(count_of($pdo, "SELECT COALESCE(SUM(download_count),0) FROM materials")) ?></b><small>Total downloads</small></div>
    <div class="stat"><div class="ic">⭐</div><b><?= count_of($pdo, "SELECT COUNT(*) FROM material_ratings") ?></b><small>Ratings given</small></div>
    <div class="stat"><div class="ic">💬</div><b><?= count_of($pdo, "SELECT COUNT(*) FROM material_comments") ?></b><small>Comments</small></div>
  </div>
  <div class="rgrid">
    <?php report_card($pdo, $defs, 'downloads_by_subject', ['Subject', 'Downloads']); ?>
    <?php report_card($pdo, $defs, 'materials_by_status', ['Status', 'Materials']); ?>
  </div>
  <?php report_card($pdo, $defs, 'top_downloaded'); ?>
  <?php report_card($pdo, $defs, 'top_rated'); ?>

<?php elseif ($tab === 'engagement'): ?>
  <div class="stats">
    <div class="stat"><div class="ic">❓</div><b><?= count_of($pdo, "SELECT COUNT(*) FROM forum_questions") ?></b><small>Forum questions</small></div>
    <div class="stat"><div class="ic">💡</div><b><?= count_of($pdo, "SELECT COUNT(*) FROM forum_answers") ?></b><small>Forum answers</small></div>
    <div class="stat"><div class="ic">👥</div><b><?= count_of($pdo, "SELECT COUNT(*) FROM study_groups") ?></b><small>Study groups</small></div>
    <div class="stat"><div class="ic">📅</div><b><?= count_of($pdo, "SELECT COUNT(*) FROM study_sessions WHERE status='scheduled' AND session_date >= CURDATE()") ?></b><small>Upcoming sessions</small></div>
  </div>
  <?php report_card($pdo, $defs, 'top_contributors'); ?>
  <div class="rgrid">
    <?php report_card($pdo, $defs, 'forum_by_subject', ['Subject', 'Questions']); ?>
    <?php report_card($pdo, $defs, 'top_groups'); ?>
  </div>

<?php else: ?>
  <div class="stats">
    <div class="stat"><div class="ic">👤</div><b><?= count_of($pdo, "SELECT COUNT(*) FROM users") ?></b><small>Total users</small></div>
    <div class="stat"><div class="ic">🎓</div><b><?= count_of($pdo, "SELECT COUNT(*) FROM users WHERE role='student'") ?></b><small>Students</small></div>
    <div class="stat"><div class="ic">🛡</div><b><?= count_of($pdo, "SELECT COUNT(*) FROM users WHERE role='admin'") ?></b><small>Admins</small></div>
    <div class="stat"><div class="ic">🆕</div><b><?= count_of($pdo, "SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)") ?></b><small>Joined in last 30 days</small></div>
  </div>
  <div class="rgrid">
    <?php report_card($pdo, $defs, 'new_users_month', ['Period', 'New_users']); ?>
    <?php report_card($pdo, $defs, 'users_by_programme', ['Programme', 'Students']); ?>
  </div>
<?php endif; ?>
<?php page_end(); ?>
