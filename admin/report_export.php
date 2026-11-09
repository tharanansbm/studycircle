<?php
// OWNER: Member 6 (Admin and Reports)
// Downloads one report as a CSV file (opens in Excel).
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/report_queries.php';
require_admin();

$key = $_GET['r'] ?? '';
$all = report_queries();
if (!isset($all[$key])) { http_response_code(404); die('Unknown report.'); }
$rows = run_report($pdo, $key);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="studycircle_' . $key . '_' . date('Y-m-d') . '.csv"');
echo "\xEF\xBB\xBF";                       // UTF-8 BOM so Excel shows Sinhala / special characters correctly
$out = fopen('php://output', 'w');
if ($rows) {
    fputcsv($out, array_map(fn($c) => str_replace('_', ' ', $c), array_keys($rows[0])));
    foreach ($rows as $r) {
        // Stop spreadsheet formulas: a cell that starts with = + - @ gets a leading apostrophe.
        fputcsv($out, array_map(fn($v) => (is_string($v) && $v !== '' && strpos('=+-@', $v[0]) !== false) ? "'" . $v : $v, array_values($r)));
    }
} else {
    fputcsv($out, ['No data']);
}
fclose($out);
exit;
