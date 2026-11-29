<?php
/**
 * API endpoint: POST /api/config/test-browser
 * Tests if the Browserless (Chromium) server is reachable via /pressure?token=...
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $host = $input['host'] ?? 'localhost';
    $port = intval($input['port'] ?? 3000);
    $token = $input['token'] ?? '';
    if (is_string($token) && str_starts_with($token, '*')) {
        $config = require __DIR__ . '/../../../config/bootstrap.php';
        $token = $config['browser']['token'] ?? '';
    }

    $url = "http://{$host}:{$port}/pressure";
    if ($token !== '') {
        $url .= '?token=' . urlencode($token);
    }

    $context = stream_context_create([
        'http' => [
            'timeout' => 5,
            'method'  => 'GET',
        ]
    ]);

    $response = @file_get_contents($url, false, $context);

    if ($response !== false) {
        $data = json_decode($response, true);
        echo json_encode([
            'success'   => true,
            'available' => true,
        ]);
    } else {
        echo json_encode([
            'success'   => true,
            'available' => false,
            'error'     => 'Could not connect to Browserless at ' . $host . ':' . $port,
        ]);
    }

} catch (Exception $e) {
    echo json_encode([
        'success'   => true,
        'available' => false,
        'error'     => $e->getMessage(),
    ]);
}
