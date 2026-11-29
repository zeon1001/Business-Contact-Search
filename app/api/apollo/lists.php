<?php
/**
 * API endpoint: GET /api/apollo/lists
 * Returns all available labels from Apollo.io (used as lists).
 */

header('Content-Type: application/json');

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../models/ApolloSync.php';

    $model = new ApolloSync($config);
    $lists = $model->getApolloLists();
    $model->close();

    echo json_encode([
        'success' => true,
        'lists'   => $lists,
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
