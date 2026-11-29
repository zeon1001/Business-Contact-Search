<?php
/**
 * API endpoint: GET /api/directory-contacts/duplicate-check
 * Finds potential duplicate contacts by matching BusinessName + FirstName + Title.
 *
 * Params: list_id, search (optional), filters (optional JSON)
 * Returns: { success, total_contacts, duplicate_groups, duplicate_contacts, groups[] }
 */

header('Content-Type: application/json');

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../models/DirectoryContacts.php';

    $listId  = isset($_GET['list_id']) ? (int)$_GET['list_id'] : 0;
    $search  = isset($_GET['search']) ? trim($_GET['search']) : '';
    $filters = isset($_GET['filters']) ? json_decode($_GET['filters'], true) : [];
    if (!is_array($filters)) $filters = [];

    if (!$listId) {
        throw new Exception("list_id is required");
    }

    $model  = new DirectoryContacts($config);
    $result = $model->findDuplicates($listId, $search, $filters);
    $model->close();

    echo json_encode(array_merge(['success' => true], $result), JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
