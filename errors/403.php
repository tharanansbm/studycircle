<?php
// OWNER: Member 7 (UI/UX and Hosting) - friendly 403 page
require_once __DIR__ . '/../config/db.php';
http_response_code(403);
$code = '403'; $title = 'Access denied'; $text = 'You do not have permission to open this page.';
include __DIR__ . '/error_layout.php';
