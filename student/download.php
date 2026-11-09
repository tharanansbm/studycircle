<?php
// OWNER: Member 3 (Notes: Browse, Download and Approve)
// Sends the file to the browser and increases the download count.
// Files live in /uploads and are NOT linked directly, so every download goes through this check.
require_once __DIR__ . '/../includes/auth.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$uid = (int)current_user_id();
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';

$q = $pdo->prepare('SELECT id, uploader_id, status, file_path, original_name FROM materials WHERE id = ?');
$q->execute([$id]);
$m = $q->fetch();
if (!$m) { http_response_code(404); die('Material not found.'); }
if ($m['status'] !== 'approved' && !$isAdmin && (int)$m['uploader_id'] !== $uid) { http_response_code(403); die('This material is not available.'); }

$path = __DIR__ . '/../uploads/' . basename($m['file_path']);
if (!is_file($path)) { http_response_code(404); die('The file is missing on the server.'); }

// Count only real downloads of approved materials (admins can preview with ?nocount=1).
if ($m['status'] === 'approved' && !($isAdmin && isset($_GET['nocount']))) {
    $pdo->prepare('UPDATE materials SET download_count = download_count + 1 WHERE id = ?')->execute([$id]);
}

$name = preg_replace('/[^A-Za-z0-9._ -]/', '_', $m['original_name']);
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $name . '"');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;
