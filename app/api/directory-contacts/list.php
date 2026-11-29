<?php
/**
 * API endpoint: GET /api/directory-contacts/list
 * Returns paginated contacts for a given directory list.
 *
 * Params: list_id (required), page, per_page, search
 * Returns: { success, total, page, per_page, total_pages, contacts[] }
 */

header('Content-Type: application/json');

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../models/DirectoryContacts.php';

    $listId  = isset($_GET['list_id'])  ? (int)$_GET['list_id']  : 0;
    $page    = isset($_GET['page'])     ? (int)$_GET['page']     : 1;
    $perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 50;
    $search  = isset($_GET['search'])   ? trim($_GET['search'])  : '';
    $filters = isset($_GET['filters'])  ? json_decode($_GET['filters'], true) : [];
    if (!is_array($filters)) $filters = [];

    if ($listId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'list_id is required']);
        exit();
    }

    $model  = new DirectoryContacts($config);
    $result = $model->getContactsByList($listId, $page, $perPage, $search, $filters);
    $model->close();

    $totalPages = $result['total'] > 0 ? (int)ceil($result['total'] / $perPage) : 1;

    echo json_encode([
        'success'     => true,
        'total'       => $result['total'],
        'page'        => $page,
        'per_page'    => $perPage,
        'total_pages' => $totalPages,
        'contacts'    => $result['contacts'],
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
