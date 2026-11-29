<?php
/**
 * API endpoint: GET /api/directory-lists/stats?id=N
 * Returns expensive stats for a single list (counts + candidate spatial query).
 */

header('Content-Type: application/json');

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../models/BusinessDirectoryList.php';

    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'id is required']);
        exit();
    }

    $model = new BusinessDirectoryList($config);
    $stats = $model->getListStats($id);
    $model->close();

    echo json_encode([
        'success' => true,
        'id'      => $id,
        'stats'   => $stats,
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
