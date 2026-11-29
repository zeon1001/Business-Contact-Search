<?php
/**
 * API endpoint: GET /api/directory-contacts/export-stats
 * Returns summary stats before CSV export (contact count, unique businesses, enriched count).
 *
 * Params: ids (comma-separated) OR list_id + filters + search
 * Returns: { success, total_contacts, unique_businesses, enriched_contacts }
 */

header('Content-Type: application/json');

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../models/DirectoryContacts.php';

    $model = new DirectoryContacts($config);
    $result = $model->getExportStats($_GET);
    $model->close();

    echo json_encode(array_merge(['success' => true], $result), JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
