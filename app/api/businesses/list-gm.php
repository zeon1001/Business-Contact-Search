<?php
/**
 * API endpoint: GET /api/businesses/list-gm
 * Returns all Google Maps entities within a map's KML polygon with full detail fields.
 *
 * Query params:
 *   map_id - Map ID (required)
 */

header('Content-Type: application/json');

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../../app/models/Map.php';

    $mapId = isset($_GET['map_id']) ? (int)$_GET['map_id'] : 0;
    if ($mapId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'map_id is required']);
        exit();
    }

    $mapModel = new Map($config);
    $businesses = $mapModel->getGoogleMapsBusinessesDetailedInMap($mapId);
    $mapModel->close();

    echo json_encode([
        'success'    => true,
        'total'      => count($businesses),
        'businesses' => $businesses,
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
