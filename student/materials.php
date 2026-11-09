<?php
// OWNER: Member 3 (Notes: Browse, Download and Approve)
// Student page: browse approved study materials (search, filter, sort, pages).
require_once __DIR__ . '/../includes/layout.php';
require_login();

if (!function_exists('mat_size')) {
    function mat_size($b) { $b = (int)$b; return $b >= 1048576 ? round($b / 1048576, 1) . ' MB' : ($b >= 1024 ? round($b / 1024) . ' KB' : $b . ' B'); }
}

$q = trim($_GET['q'] ?? '');
$subject = (int)($_GET['subject'] ?? 0);
$sort = $_GET['sort'] ?? 'newest';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;

$orders = [
    'newest'    => 'm.created_at DESC',
    'downloads' => 'm.download_count DESC, m.created_at DESC',
    'rating'    => 'COALESCE(avg_rating, 0) DESC, rating_count DESC',
    'title'     => 'm.title ASC',
];
if (!isset($orders[$sort])) $sort = 'newest';

$where = "m.status = 'approved'";
$params = [];
if ($subject > 0) { $where .= ' AND m.subject_id = ?'; $params[] = $subject; }
if ($q !== '') {
    $where .= ' AND (m.title LIKE ? OR m.description LIKE ? OR u.full_name LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%");
}

$count = $pdo->prepare("SELECT COUNT(*) FROM materials m JOIN users u ON u.id = m.uploader_id WHERE $where");
$count->execute($params);
$total = (int)$count->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$sql = "SELECT m.id, m.title, m.description, m.file_type, m.file_size, m.download_count, m.created_at,
               s.code AS subject_code, u.full_name AS uploader,
               (SELECT ROUND(AVG(r.rating), 1) FROM material_ratings r WHERE r.material_id = m.id) AS avg_rating,
               (SELECT COUNT(*) FROM material_ratings r WHERE r.material_id = m.id) AS rating_count
        FROM materials m
        JOIN subjects s ON s.id = m.subject_id
        JOIN users u ON u.id = m.uploader_id
        WHERE $where ORDER BY {$orders[$sort]} LIMIT $perPage OFFSET $offset";
$list = $pdo->prepare($sql);
$list->execute($params);
$materials = $list->fetchAll();
$subjects = $pdo->query('SELECT id, code, name FROM subjects ORDER BY name')->fetchAll();

function page_link($p) {
    $qs = $_GET; $qs['page'] = $p;
    return '?' . http_build_query($qs);
}

page_start('Study Materials', 'student', 'materials');
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/materials.css">
<h1>Study Materials</h1>
<p class="lead"><?= $total ?> approved material<?= $total === 1 ? '' : 's' ?> shared by students</p>

<form class="filters" method="get">
  <input name="q" value="<?= h($q) ?>" placeholder="Search title, description or uploader">
  <select name="subject"><option value="0">All subjects</option>
    <?php foreach ($subjects as $s): ?>
      <option value="<?= (int)$s['id'] ?>" <?= $subject === (int)$s['id'] ? 'selected' : '' ?>><?= h($s['code'] . ' - ' . $s['name']) ?></option>
    <?php endforeach; ?></select>
  <select name="sort">
    <?php foreach (['newest' => 'Newest', 'downloads' => 'Most downloaded', 'rating' => 'Top rated', 'title' => 'Title A-Z'] as $k => $label): ?>
      <option value="<?= $k ?>" <?= $sort === $k ? 'selected' : '' ?>><?= $label ?></option>
    <?php endforeach; ?></select>
  <button class="btn">Filter</button>
  <?php if ($q !== '' || $subject > 0 || $sort !== 'newest'): ?><a class="btn blue" href="materials.php">Reset</a><?php endif; ?>
</form>

<?php if (!$materials): ?>
  <div class="box"><p class="lead" style="margin:0">No materials found. Try a different search, or upload one from <a href="uploads.php">My Uploads</a>.</p></div>
<?php else: ?>
<div class="mgrid">
  <?php foreach ($materials as $m): ?>
  <div class="mcard">
    <div class="meta"><span class="tag"><?= h($m['subject_code']) ?></span><span><?= h(strtoupper($m['file_type'])) ?> · <?= h(mat_size($m['file_size'])) ?></span></div>
    <h3><a href="material_view.php?id=<?= (int)$m['id'] ?>"><?= h($m['title']) ?></a></h3>
    <p><?= h(mb_strimwidth((string)$m['description'], 0, 110, '…')) ?></p>
    <div class="meta"><span>by <?= h($m['uploader']) ?></span><span><?= h(substr($m['created_at'], 0, 10)) ?></span>
      <span class="star"><?= $m['rating_count'] ? '★ ' . h($m['avg_rating']) . ' (' . (int)$m['rating_count'] . ')' : '☆ No ratings' ?></span></div>
    <div class="foot"><small>⬇ <?= (int)$m['download_count'] ?> downloads</small>
      <a class="btn" href="download.php?id=<?= (int)$m['id'] ?>">Download</a></div>
  </div>
  <?php endforeach; ?>
</div>
<?php if ($pages > 1): ?>
<div class="pager">
  <?php if ($page > 1): ?><a href="<?= h(page_link($page - 1)) ?>">« Prev</a><?php endif; ?>
  <?php for ($i = 1; $i <= $pages; $i++): ?>
    <?= $i === $page ? '<span class="cur">' . $i . '</span>' : '<a href="' . h(page_link($i)) . '">' . $i . '</a>' ?>
  <?php endfor; ?>
  <?php if ($page < $pages): ?><a href="<?= h(page_link($page + 1)) ?>">Next »</a><?php endif; ?>
</div>
<?php endif; endif; ?>
<?php page_end(); ?>
