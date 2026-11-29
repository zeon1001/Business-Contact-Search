<?php
/**
 * API endpoint: GET /api/businesses/director?first=<name>&last=<name>
 * Returns businesses associated with a director by first/last name.
 */

header('Content-Type: application/json');

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../../app/models/Business.php';

    $first = isset($_GET['first']) ? trim($_GET['first']) : '';
    $last  = isset($_GET['last'])  ? trim($_GET['last'])  : '';

    if ($first === '' && $last === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Missing first or last name']);
        exit();
    }

    $business   = new Business($config);
    $businesses = $business->getBusinessesByDirector($first, $last);
    $business->close();

    echo json_encode([
        'success'    => true,
        'director'   => trim($first . ' ' . $last),
        'count'      => count($businesses),
        'businesses' => $businesses,
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
