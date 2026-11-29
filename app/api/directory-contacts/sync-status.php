<?php
/**
 * API endpoint: GET /api/directory-contacts/sync-status
 * Returns contact sync status for a directory list.
 *
 * Params: list_id (required)
 * Returns: { success, total_businesses, synced_businesses, unsynced_businesses, total_contacts }
 */

header('Content-Type: application/json');

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../models/DirectoryContacts.php';

    $listId = isset($_GET['list_id']) ? (int)$_GET['list_id'] : 0;

    if ($listId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'list_id is required']);
        exit();
    }

    $model  = new DirectoryContacts($config);
    $status = $model->getSyncStatus($listId);
    $model->close();

    echo json_encode(array_merge(['success' => true], $status), JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
