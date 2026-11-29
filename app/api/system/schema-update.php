<?php
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); header('Allow: POST');
    echo json_encode(['success'=>false, 'error'=>'POST required']); exit;
}
if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest' || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site') {
    http_response_code(403);
    echo json_encode(['success'=>false, 'error'=>'Same-origin application request required']); exit;
}
$connection = null; $lockName = null; $locked = false;
try {
    require_once __DIR__ . '/../../models/SchemaUpdater.php';
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    $db = $config['database'];
    $connection = new mysqli($db['host'], $db['user'], $db['pass'], $db['db'], $db['port']);
    if ($connection->connect_errno) throw new RuntimeException('Database connection failed');
    $connection->set_charset('utf8mb4');
    $lockName = 'bcs_schema_' . substr(hash('sha256', $db['db']), 0, 40);
    $lock = $connection->prepare('SELECT GET_LOCK(?, 0) acquired');
    $lock->bind_param('s', $lockName); $lock->execute();
    $locked = (int)$lock->get_result()->fetch_assoc()['acquired'] === 1;
    if (!$locked) {
        http_response_code(409);
        throw new RuntimeException('A database schema check is already running. Try again shortly.');
    }
    // Bound waits for metadata locks held by other application requests.
    $connection->query('SET SESSION lock_wait_timeout=15');
    $root = __DIR__ . '/../../../database/';
    $updater = new SchemaUpdater($connection);
    $result = $updater->run([
        $root . 'schema_application.sql',
        $root . 'schema_business_matches.sql',
        $root . 'schema_page_sessions.sql',
        $root . 'schema_managed_businesses.sql',
        $root . 'schema_business_social_media.sql',
    ]);
    if (!$result['success']) http_response_code(500);
    echo json_encode($result, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $e) {
    if (http_response_code() < 400) http_response_code(500);
    error_log('Schema check: ' . $e->getMessage());
    echo json_encode(['success'=>false, 'error'=>$e->getMessage()], JSON_INVALID_UTF8_SUBSTITUTE);
} finally {
    if ($connection instanceof mysqli) {
        if ($locked) {
            try {
                $release = $connection->prepare('SELECT RELEASE_LOCK(?)');
                $release->bind_param('s', $lockName); $release->execute();
            } catch (Throwable $e) { error_log('Schema check lock release: ' . $e->getMessage()); }
        }
        $connection->close();
    }
}
