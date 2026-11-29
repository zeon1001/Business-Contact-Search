<?php
/**
 * API endpoint: GET /api/businesses/match
 * Matches Companies Office businesses with Google Maps businesses within a map polygon
 * by name similarity and geocode proximity.
 *
 * Query params:
 *   map_id       - Map ID (required)
 *   threshold    - Minimum name similarity percentage 0-100 (default 60)
 *   max_distance - Maximum geocode distance in meters (default 50)
 */

header('Content-Type: application/json');

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../../app/models/Map.php';

    $mapId       = isset($_GET['map_id'])       ? (int)$_GET['map_id']       : 0;
    $threshold   = isset($_GET['threshold'])     ? (int)$_GET['threshold']    : 60;
    $maxDistance  = isset($_GET['max_distance'])  ? (int)$_GET['max_distance'] : 50;
    $nameWeight  = isset($_GET['name_weight'])   ? (int)$_GET['name_weight']  : 70;

    if ($mapId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'map_id is required']);
        exit();
    }

    $threshold  = max(0, min(100, $threshold));
    $maxDistance = max(0, min(200, $maxDistance));
    $nameWeight = max(0, min(100, $nameWeight));

    $mapModel = new Map($config);
    $result   = $mapModel->matchBusinessesInMap($mapId, $threshold, $maxDistance, $nameWeight);
    $mapModel->close();

    echo json_encode(array_merge(['success' => true], $result),
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
