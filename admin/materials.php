<?php
// OWNER: Member 3 (Notes: Browse, Download and Approve)
// Admin page: approve / reject / delete uploaded materials.
require_once __DIR__ . '/../includes/layout.php';
require_admin();

$tabs = ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'];
$tab = $_GET['status'] ?? 'pending';
if (!isset($tabs[$tab])) $tab = 'pending';
$search = trim($_GET['q'] ?? '');

$msg = $_SESSION['flash_ok'] ?? '';
$err = $_SESSION['flash_err'] ?? '';
unset($_SESSION['flash_ok'], $_SESSION['flash_err']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $back = 'materials.php?status=' . urlencode($_POST['tab'] ?? 'pending');

    if ($action === 'approve') {
        $pdo->prepare("UPDATE materials SET status='approved', reject_reason=NULL WHERE id=?")->execute([$id]);
        $_SESSION['flash_ok'] = 'Material approved.';
    } elseif ($action === 'reject') {
        $reason = trim($_POST['reason'] ?? '');
        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 255) {
            $_SESSION['flash_err'] = 'Please give a reason (3 to 255 characters).';
        } else {
            $pdo->prepare("UPDATE materials SET status='rejected', reject_reason=? WHERE id=?")->execute([$reason, $id]);
            $_SESSION['flash_ok'] = 'Material rejected.';
        }
    } elseif ($action === 'delete') {
        $f = $pdo->prepare('SELECT file_path FROM materials WHERE id = ?');
        $f->execute([$id]);
        $row = $f->fetch();
        if ($row) {
            $pdo->prepare('DELETE FROM materials WHERE id = ?')->execute([$id]);
            $path = __DIR__ . '/../uploads/' . basename($row['file_path']);
            if (is_file($path)) @unlink($path);
            $_SESSION['flash_ok'] = 'Material deleted.';
        }
    }
    header('Location: ' . $back); exit;
}

$counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'all' => 0];
foreach ($pdo->query('SELECT status, COUNT(*) AS c FROM materials GROUP BY status')->fetchAll() as $r) {
    $counts[$r['status']] = (int)$r['c'];
    $counts['all'] += (int)$r['c'];
}

$where = '1=1'; $params = [];
if ($tab !== 'all') { $where .= ' AND m.status = ?'; $params[] = $tab; }
if ($search !== '') {
    $where .= ' AND (m.title LIKE ? OR u.full_name LIKE ? OR s.code LIKE ?)';
    array_push($params, "%$search%", "%$search%", "%$search%");
}
$q = $pdo->prepare("SELECT m.*, s.code AS subject_code, u.full_name AS uploader, u.student_id
                    FROM materials m JOIN subjects s ON s.id = m.subject_id JOIN users u ON u.id = m.uploader_id
                    WHERE $where ORDER BY m.created_at DESC");
$q->execute($params);
$rows = $q->fetchAll();

page_start('Manage Materials', 'admin', 'materials');
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/materials.css">
<h1>Manage Materials</h1><p class="lead">Review what students upload before it becomes public.</p>
<?php if ($msg): ?><div class="ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="err"><?= h($err) ?></div><?php endif; ?>

<div class="tabs"><?php foreach ($tabs as $k => $label): ?>
  <a class="<?= $tab === $k ? 'on' : '' ?>" href="?status=<?= $k ?>"><?= $label ?> (<?= $counts[$k] ?>)</a><?php endforeach; ?></div>

<div class="box">
  <form class="inline" method="get"><input type="hidden" name="status" value="<?= h($tab) ?>">
    <input name="q" value="<?= h($search) ?>" placeholder="Search title, uploader or subject code"><button class="btn">Search</button></form>
  <div style="overflow-x:auto"><table>
    <tr><th>Title</th><th>Subject</th><th>Uploader</th><th>File</th><th>Date</th><th>Status</th><th>Actions</th></tr>
    <?php foreach ($rows as $m): ?>
    <tr>
      <td><a href="../student/material_view.php?id=<?= (int)$m['id'] ?>"><?= h($m['title']) ?></a></td>
      <td><span class="tag"><?= h($m['subject_code']) ?></span></td>
      <td><?= h($m['uploader']) ?><br><small><?= h($m['student_id']) ?></small></td>
      <td><a href="../student/download.php?id=<?= (int)$m['id'] ?>&nocount=1"><?= h(strtoupper($m['file_type'])) ?></a></td>
      <td><?= h(substr($m['created_at'], 0, 10)) ?></td>
      <td><span class="st st-<?= h($m['status']) ?>"><?= h($m['status']) ?></span>
        <?php if ($m['status'] === 'rejected' && $m['reject_reason']): ?><br><small><?= h($m['reject_reason']) ?></small><?php endif; ?></td>
      <td>
        <?php if ($m['status'] !== 'approved'): ?>
        <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="tab" value="<?= h($tab) ?>">
          <input type="hidden" name="action" value="approve"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button class="btn">Approve</button></form>
        <?php endif; ?>
        <form method="post" style="display:inline" onsubmit="return confirm('Delete this material and its file?')"><?= csrf_field() ?><input type="hidden" name="tab" value="<?= h($tab) ?>">
          <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button class="btn red">Delete</button></form>
        <?php if ($m['status'] !== 'rejected'): ?>
        <form method="post" class="reject-form"><?= csrf_field() ?><input type="hidden" name="tab" value="<?= h($tab) ?>">
          <input type="hidden" name="action" value="reject"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
          <input name="reason" placeholder="Reason to reject" maxlength="255"><button class="btn blue">Reject</button></form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7">Nothing here.</td></tr><?php endif; ?>
  </table></div>
</div>
<?php page_end(); ?>
