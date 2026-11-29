<?php
/**
 * API endpoint: POST /api/apollo/people-sync-status
 * Returns the count of businesses pending people sync and total synced.
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../models/ApolloSync.php';

    $input = json_decode(file_get_contents('php://input'), true);
    $listId = isset($input['list_id']) ? (int)$input['list_id'] : 0;

    if ($listId <= 0) {
        throw new Exception("List ID is required");
    }

    $model = new ApolloSync($config);
    $status = $model->getPeopleSyncStatus($listId);
    $model->close();

    echo json_encode(array_merge(['success' => true], $status), JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
