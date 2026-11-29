<?php
/**
 * API endpoint: GET /api/enrichment/nominatim-status
 * Checks if the local Nominatim server is up and responsive.
 * Returns { success: true, available: bool }
 */

header('Content-Type: application/json');

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    $geocodingUrl = rtrim($config['geocoding']['url'] ?? 'http://localhost:8080', '/');
    $url = $geocodingUrl . '/status';

    $context = stream_context_create([
        'http' => [
            'timeout' => 3,
            'method'  => 'GET',
        ]
    ]);

    $response = @file_get_contents($url, false, $context);

    echo json_encode([
        'success'   => true,
        'available' => ($response !== false),
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success'   => true,
        'available' => false,
    ]);
}
