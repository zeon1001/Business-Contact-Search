<?php
header('Content-Type: application/json');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['success' => false, 'error' => 'POST required']);
    exit;
}
// A custom header prevents cross-origin form submissions from creating tables.
if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest'
    || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Same-origin application request required']);
    exit;
}
$connection = null;
try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    $db = $config['database'];
    $connection = new mysqli($db['host'], $db['user'], $db['pass'], $db['db'], $db['port']);
    if ($connection->connect_errno) throw new RuntimeException('Database connection failed');
    $connection->set_charset('utf8mb4');
    require_once __DIR__ . '/../../models/SchemaUpdater.php';
    $updater = new SchemaUpdater($connection);
    $result = $updater->run([__DIR__ . '/../../../database/schema_managed_businesses.sql']);
    if (!$result['success']) http_response_code(500);
    echo json_encode($result, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
    ], JSON_INVALID_UTF8_SUBSTITUTE);
} finally {
    if ($connection instanceof mysqli) $connection->close();
}
