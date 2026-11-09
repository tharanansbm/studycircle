<?php
// Shared by 404.php and 403.php. Expects $code, $title, $text.
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($code . ' ' . $title) ?> | NSBM StudyCircle</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/site.css"></head>
<body>
<header class="top"><a class="logo" href="<?= BASE_URL ?>/index.php"><img src="<?= BASE_URL ?>/assets/img/logo.png" alt="NSBM StudyCircle"></a></header>
<main style="text-align:center;padding:90px 20px;min-height:60vh">
  <div style="font-size:6rem;font-weight:700;color:var(--green);line-height:1"><?= htmlspecialchars($code) ?></div>
  <h1 style="margin:10px 0"><?= htmlspecialchars($title) ?></h1>
  <p style="color:var(--muted)"><?= htmlspecialchars($text) ?></p>
  <a class="pill fill" href="<?= BASE_URL ?>/index.php" style="display:inline-flex;margin-top:14px">Back to Home</a>
</main>
</body></html>
