<?php
/**
 * API endpoint: POST /api/businesses/unlink
 * Removes links between CO and GM business pairs from the business_matches table.
 *
 * Request body (JSON):
 *   { "pairs": [{"co_id": 123, "gm_id": "abc"}, ...] }
 *
 * Response:
 *   { "success": true, "unlinked": 2 }
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../../app/models/Map.php';

    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input || !isset($input['pairs']) || !is_array($input['pairs'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'pairs array is required']);
        exit();
    }

    $pairs = [];
    foreach ($input['pairs'] as $p) {
        $coId = isset($p['co_id']) ? (int)$p['co_id'] : 0;
        $gmId = isset($p['gm_id']) ? (string)$p['gm_id'] : '';
        if ($coId > 0 && $gmId !== '') {
            $pairs[] = ['co_nzbn' => $coId, 'gm_id' => $gmId];
        }
    }

    if (empty($pairs)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'No valid pairs provided']);
        exit();
    }

    $mapModel = new Map($config);
    $count = $mapModel->unlinkBusinesses($pairs);
    $mapModel->close();

    echo json_encode(['success' => true, 'unlinked' => $count], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
