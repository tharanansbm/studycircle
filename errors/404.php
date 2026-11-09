<?php
// OWNER: Member 7 (UI/UX and Hosting) - friendly 404 page
require_once __DIR__ . '/../config/db.php';
http_response_code(404);
$code = '404'; $title = 'Page not found'; $text = 'The page you are looking for does not exist or was moved.';
include __DIR__ . '/error_layout.php';
