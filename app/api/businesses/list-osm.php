<?php
/**
 * API endpoint: GET /api/businesses/list-osm
 * Returns all OpenStreetMap POIs within a map's KML polygon.
 *
 * Query params:
 *   map_id - Map ID (required)
 */

header('Content-Type: application/json');

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../../app/models/Map.php';
    require_once __DIR__ . '/../../../app/models/Osm.php';

    $mapId = isset($_GET['map_id']) ? (int)$_GET['map_id'] : 0;
    if ($mapId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'map_id is required']);
        exit();
    }

    // Get polygon coordinates from the map
    $mapModel = new Map($config);
    $map = $mapModel->getById($mapId);
    if (!$map) {
        $mapModel->close();
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Map not found']);
        exit();
    }

    $coords = $mapModel->parseKmlCoordinates($map['coordinates']);
    $mapModel->close();

    if (count($coords) < 3) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Polygon must have at least 3 coordinate points']);
        exit();
    }

    // Query OSM database for POIs within the polygon
    $osmModel = new Osm($config);
    $pois = $osmModel->getPoisInPolygon($coords);
    $osmModel->close();

    // Normalize response to match businesses format
    $businesses = [];
    foreach ($pois as $poi) {
        $businesses[] = [
            'name'          => $poi['name'],
            'business_type' => $poi['business_type'],
            'lat'           => $poi['lat'],
            'lon'           => $poi['lon'],
            'geocode'       => round($poi['lat'], 6) . ',' . round($poi['lon'], 6),
        ];
    }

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
