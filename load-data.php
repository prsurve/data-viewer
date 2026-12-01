<?php
$DV_JSON = true; // config.php errors are returned as JSON
include 'config.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

// Validate user input: never interpolate raw request values into SQL.
$limit = filter_var($_GET['limit'] ?? 25, FILTER_VALIDATE_INT, ['options' => ['default' => 25]]);
$limit = max(1, min(500, $limit));
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['default' => 1]]);
$page = max(1, $page);

$resultTotal = $db->query('SELECT COUNT(*) FROM `' . DB_TABLE . '`');
if (!$resultTotal) {
    dv_fail('Query failed: ' . $db->error, 500);
}
$totalRows = (int) $resultTotal->fetch_row()[0];
$totalPages = max(1, (int) ceil($totalRows / $limit));
$page = min($page, $totalPages);
$offset = ($page - 1) * $limit;

$result = $db->query('SELECT * FROM `' . DB_TABLE . "` ORDER BY srno DESC LIMIT $limit OFFSET $offset");
if (!$result) {
    dv_fail('Query failed: ' . $db->error, 500);
}

// Column names come from the result set itself (no extra SHOW COLUMNS query).
$columns = [];
foreach ($result->fetch_fields() as $field) {
    $columns[] = $field->name;
}

$data = [];
while ($row = $result->fetch_row()) {
    $data[] = $row;
}

// Numbers are real ints (not strings) so the front end can do arithmetic safely.
echo json_encode([
    'columns'    => $columns,
    'data'       => $data,
    'totalRows'  => $totalRows,
    'page'       => $page,
    'limit'      => $limit,
    'totalPages' => $totalPages,
], JSON_INVALID_UTF8_SUBSTITUTE);
