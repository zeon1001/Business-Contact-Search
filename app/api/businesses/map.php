<?php
/**
 * API endpoint for business map data
 * Returns all geocoded businesses for map display
 */

header('Content-Type: application/json');

try {
    // Load configuration
    $config = require __DIR__ . '/../../../config/bootstrap.php';

    // Load Business model
    require_once __DIR__ . '/../../../app/models/Business.php';

    // Create business instance and fetch data
    $business = new Business($config);
    $businesses = $business->getAllGeocodedBusinesses(1500); // Get up to 1500 businesses
    $business->close();

    // Return as JSON
    echo json_encode([
        'success' => true,
        'count' => count($businesses),
        'businesses' => $businesses
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'debug' => [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]
    ]);
}
