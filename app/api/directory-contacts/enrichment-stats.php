<?php
/**
 * API endpoint: GET /api/directory-contacts/enrichment-stats
 * Returns enrichment availability stats for selected contacts.
 * Parses RawApolloJson to determine email/phone availability.
 *
 * Params:
 *   ids      - comma-separated contact IDs (for specific selection)
 *   list_id  - directory list ID (for all-matching-filter mode)
 *   filters  - JSON-encoded filter array (for all-matching-filter mode)
 *   search   - freeform search string (for all-matching-filter mode)
 *
 * Returns: { success, total, already_enriched, email_available, phone_available, contact_ids[], enriched_ids[] }
 */

header('Content-Type: application/json');

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../models/DirectoryContacts.php';

    $ids     = isset($_GET['ids']) ? array_map('intval', array_filter(explode(',', $_GET['ids']))) : [];
    $listId  = isset($_GET['list_id']) ? (int)$_GET['list_id'] : 0;
    $search  = isset($_GET['search'])  ? trim($_GET['search']) : '';
    $filters = isset($_GET['filters']) ? json_decode($_GET['filters'], true) : [];
    if (!is_array($filters)) $filters = [];

    if (empty($ids) && $listId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Either ids or list_id is required']);
        exit();
    }

    $model = new DirectoryContacts($config);

    if (!empty($ids)) {
        $stats = $model->getEnrichmentStats($ids, $listId, '', []);
    } else {
        $stats = $model->getEnrichmentStats([], $listId, $search, $filters);
    }

    $model->close();

    echo json_encode([
        'success'           => true,
        'total'             => $stats['total'],
        'already_enriched'  => $stats['already_enriched'],
        'email_available'   => $stats['email_available'],
        'phone_available'   => $stats['phone_available'],
        'contact_ids'       => $stats['contact_ids'],
        'enriched_ids'      => $stats['enriched_ids'],
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
