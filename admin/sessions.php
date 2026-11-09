<?php
// OWNER: Team Leader (Study Sessions)
// Admin page: list, cancel, restore and delete study sessions.
require_once __DIR__ . '/../includes/layout.php';
require_admin();
date_default_timezone_set('Asia/Colombo');

$today = date('Y-m-d');
$tabs = ['upcoming' => 'Upcoming', 'past' => 'Past', 'cancelled' => 'Cancelled', 'all' => 'All'];
$tab = $_GET['tab'] ?? 'upcoming';
if (!isset($tabs[$tab])) $tab = 'upcoming';
$search = trim($_GET['q'] ?? '');
$msg = $_SESSION['flash_ok'] ?? '';
unset($_SESSION['flash_ok']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'cancel' || $action === 'restore') {
        $pdo->prepare('UPDATE study_sessions SET status = ? WHERE id = ?')->execute([$action === 'cancel' ? 'cancelled' : 'scheduled', $id]);
        $_SESSION['flash_ok'] = $action === 'cancel' ? 'Session cancelled.' : 'Session restored.';
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM study_sessions WHERE id = ?')->execute([$id]);
        $_SESSION['flash_ok'] = 'Session deleted.';
    }
    header('Location: sessions.php?tab=' . urlencode($_POST['tab'] ?? 'upcoming')); exit;
}

$where = '(ss.topic LIKE ? OR g.name LIKE ?)';
$params = ["%$search%", "%$search%"];
if ($tab === 'upcoming') { $where .= " AND ss.session_date >= ? AND ss.status = 'scheduled'"; $params[] = $today; }
elseif ($tab === 'past') { $where .= ' AND ss.session_date < ?'; $params[] = $today; }
elseif ($tab === 'cancelled') { $where .= " AND ss.status = 'cancelled'"; }
$q = $pdo->prepare("SELECT ss.*, g.name AS group_name, u.full_name AS creator
    FROM study_sessions ss JOIN study_groups g ON g.id = ss.group_id JOIN users u ON u.id = ss.created_by
    WHERE $where ORDER BY ss.session_date " . ($tab === 'past' ? 'DESC' : 'ASC') . ', ss.start_time LIMIT 300');
$q->execute($params);
$rows = $q->fetchAll();

page_start('Manage Sessions', 'admin', 'sessions');
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/groups.css">
<h1>Manage Sessions</h1><p class="lead">All study sessions scheduled by students.</p>
<?php if ($msg): ?><div class="ok"><?= h($msg) ?></div><?php endif; ?>
<div class="tabs"><?php foreach ($tabs as $k => $label): ?><a class="<?= $tab === $k ? 'on' : '' ?>" href="?tab=<?= $k ?>"><?= $label ?></a><?php endforeach; ?></div>
<div class="box">
  <form class="inline" method="get"><input type="hidden" name="tab" value="<?= h($tab) ?>"><input name="q" value="<?= h($search) ?>" placeholder="Search topic or group"><button class="btn">Search</button></form>
  <div style="overflow-x:auto"><table>
    <tr><th>Date</th><th>Time</th><th>Topic</th><th>Group</th><th>Location</th><th>By</th><th>Status</th><th>Actions</th></tr>
    <?php foreach ($rows as $s): $off = $s['status'] === 'cancelled'; ?>
    <tr><td><?= h($s['session_date']) ?></td><td><?= h(substr($s['start_time'], 0, 5)) ?><?= $s['end_time'] ? ' - ' . h(substr($s['end_time'], 0, 5)) : '' ?></td>
      <td><?= h($s['topic']) ?></td><td><a href="../student/group.php?id=<?= (int)$s['group_id'] ?>"><?= h($s['group_name']) ?></a></td>
      <td><?= h($s['location']) ?></td><td><?= h($s['creator']) ?></td>
      <td><span class="<?= $off ? 'badge-bad' : 'badge-ok' ?>"><?= h($s['status']) ?></span></td>
      <td style="white-space:nowrap">
        <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="tab" value="<?= h($tab) ?>"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
          <input type="hidden" name="action" value="<?= $off ? 'restore' : 'cancel' ?>"><button class="btn blue"><?= $off ? 'Restore' : 'Cancel' ?></button></form>
        <form method="post" style="display:inline" onsubmit="return confirm('Delete this session?')"><?= csrf_field() ?><input type="hidden" name="tab" value="<?= h($tab) ?>"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
          <input type="hidden" name="action" value="delete"><button class="btn red">Delete</button></form></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8">No sessions found.</td></tr><?php endif; ?>
  </table></div>
</div>
<?php page_end(); ?>
