<?php
/**
 * API endpoint: GET /api/businesses/list
 * Returns paginated businesses with optional search and KML boundary filter.
 *
 * Query params:
 *   page     - Page number (default 1)
 *   per_page - Rows per page (default 50, max 200)
 *   search      - Search term
 *   map_id      - Filter to businesses within this KML map boundary
 *   link_filter - 'linked' or 'unlinked' (default: all)
 *   mode        - 'rows' skips counting; 'count' returns only totals; default 'all'
 */

header('Content-Type: application/json');

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../../app/models/Business.php';

    $page       = isset($_GET['page'])        ? (int)$_GET['page']        : 1;
    $perPage    = isset($_GET['per_page'])     ? (int)$_GET['per_page']   : 50;
    $search     = isset($_GET['search'])       ? trim($_GET['search'])    : '';
    $mapId      = isset($_GET['map_id'])       ? (int)$_GET['map_id']    : 0;
    $linkFilter = isset($_GET['link_filter'])  ? trim($_GET['link_filter']) : '';

    // map_id is required — the businesses page requires a map selection
    if ($mapId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'map_id is required']);
        exit();
    }

    // Build WKT polygon from map_id
    $wkt = null;
    if ($mapId > 0) {
        require_once __DIR__ . '/../../../app/models/Map.php';
        $mapModel = new Map($config);
        $map = $mapModel->getById($mapId);
        if (!$map) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Map not found']);
            exit();
        }

        $coords = $mapModel->parseKmlCoordinates($map['coordinates']);
        $mapModel->close();

        if (count($coords) >= 3) {
            // Ensure closed
            $first = $coords[0];
            $last  = $coords[count($coords) - 1];
            if ($first[0] !== $last[0] || $first[1] !== $last[1]) {
                $coords[] = $first;
            }
            $wktPoints = [];
            foreach ($coords as $c) {
                $wktPoints[] = $c[1] . ' ' . $c[0]; // lng lat for WKT
            }
            $wkt = 'POLYGON((' . implode(',', $wktPoints) . '))';
        }
    }

    $mode = $_GET['mode'] ?? 'all';
    if (!in_array($mode, ['all', 'rows', 'basic', 'count'], true)) $mode = 'all';
    $page = max(1, $page);
    $perPage = max(1, min(200, $perPage));

    $business = new Business($config);
    $result   = $business->getPaginated($page, $perPage, $search, $wkt, $linkFilter, $mode);
    $business->close();

    $totalPages = $result['total'] === null ? null : (int)ceil($result['total'] / $perPage);

    echo json_encode([
        'success'     => true,
        'total'       => $result['total'],
        'page'        => $page,
        'per_page'    => $perPage,
        'total_pages' => $totalPages,
        'businesses'  => $result['businesses'],
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
