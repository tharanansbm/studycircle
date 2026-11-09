<?php
// OWNER: Member 5 (Ratings and Comments)
// Handles the forms from includes/feedback.php (rate, remove rating, add / edit / delete comment).
require_once __DIR__ . '/../includes/feedback.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . BASE_URL . '/student/materials.php'); exit; }
csrf_check();

$uid = (int)current_user_id();
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
$mid = (int)($_POST['material_id'] ?? 0);
$action = $_POST['action'] ?? '';
$back = feedback_back_url($mid) . '#feedback';

function done($url, $text, $type = 'fb_ok') { $_SESSION[$type] = $text; header('Location: ' . $url); exit; }

// Only approved materials can be rated or commented on.
$m = $pdo->prepare("SELECT id FROM materials WHERE id = ? AND status = 'approved'");
$m->execute([$mid]);
if (!$m->fetch()) done(BASE_URL . '/student/materials.php', 'That material is not available.', 'fb_err');

if ($action === 'rate') {
    $rating = (int)($_POST['rating'] ?? 0);
    if ($rating < 1 || $rating > 5) done($back, 'Please choose 1 to 5 stars.', 'fb_err');
    $e = $pdo->prepare('SELECT id FROM material_ratings WHERE material_id = ? AND user_id = ?');
    $e->execute([$mid, $uid]);
    if ($e->fetch()) $pdo->prepare('UPDATE material_ratings SET rating = ? WHERE material_id = ? AND user_id = ?')->execute([$rating, $mid, $uid]);
    else $pdo->prepare('INSERT INTO material_ratings (material_id, user_id, rating) VALUES (?,?,?)')->execute([$mid, $uid, $rating]);
    done($back, 'Thanks! Your rating was saved.');
}
if ($action === 'rate_remove') {
    $pdo->prepare('DELETE FROM material_ratings WHERE material_id = ? AND user_id = ?')->execute([$mid, $uid]);
    done($back, 'Your rating was removed.');
}
if ($action === 'comment_add') {
    $text = trim($_POST['comment'] ?? '');
    if (mb_strlen($text) < 2 || mb_strlen($text) > 1000) done($back, 'Comment must be 2 to 1000 characters.', 'fb_err');
    $pdo->prepare('INSERT INTO material_comments (material_id, user_id, comment) VALUES (?,?,?)')->execute([$mid, $uid, $text]);
    done($back, 'Comment posted.');
}

$cid = (int)($_POST['comment_id'] ?? 0);
$c = $pdo->prepare('SELECT user_id FROM material_comments WHERE id = ? AND material_id = ?');
$c->execute([$cid, $mid]);
$cm = $c->fetch();
if (!$cm) done($back, 'Comment not found.', 'fb_err');

if ($action === 'comment_update') {
    $text = trim($_POST['comment'] ?? '');
    if ((int)$cm['user_id'] !== $uid) done($back, 'You can only edit your own comments.', 'fb_err');
    if (mb_strlen($text) < 2 || mb_strlen($text) > 1000) done($back, 'Comment must be 2 to 1000 characters.', 'fb_err');
    $pdo->prepare('UPDATE material_comments SET comment = ? WHERE id = ?')->execute([$text, $cid]);
    done($back, 'Comment updated.');
}
if ($action === 'comment_delete') {
    if ((int)$cm['user_id'] !== $uid && !$isAdmin) done($back, 'You can only delete your own comments.', 'fb_err');
    $pdo->prepare('DELETE FROM material_comments WHERE id = ?')->execute([$cid]);
    done($back, 'Comment deleted.');
}
done($back, 'Unknown action.', 'fb_err');
