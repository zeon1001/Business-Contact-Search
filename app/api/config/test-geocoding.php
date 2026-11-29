<?php
/**
 * API endpoint: POST /api/config/test-geocoding
 * Tests if the geocoding (Nominatim) server is reachable.
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $url = rtrim($input['url'] ?? 'http://localhost:8080', '/') . '/status';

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
