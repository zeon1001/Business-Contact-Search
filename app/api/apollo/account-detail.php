<?php
/**
 * API endpoint: POST /api/apollo/account-detail
 * Fetches full account details from Apollo.io API.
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
    $apolloId = isset($input['apollo_id']) ? trim($input['apollo_id']) : '';

    if (empty($apolloId)) {
        throw new Exception("Apollo account ID is required");
    }

    $model = new ApolloSync($config);
    $account = $model->apolloRequest('GET', '/accounts/' . urlencode($apolloId));
    $model->close();

    echo json_encode([
        'success' => true,
        'account' => $account['account'] ?? $account,
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
