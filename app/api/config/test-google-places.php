<?php
/**
 * API endpoint: POST /api/config/test-google-places
 * Tests Google Places API (New) connectivity.
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $api_key = $input['api_key'] ?? '';

    if (empty($api_key)) {
        echo json_encode(['success' => true, 'available' => false, 'error' => 'No API key provided']);
        exit();
    }

    // If key is masked, use existing config value
    if (is_string($api_key) && preg_match('/^\*{4,}/', $api_key)) {
        $config = require __DIR__ . '/../../../config/bootstrap.php';
        $api_key = $config['google_places']['api_key'] ?? '';
        if (empty($api_key)) {
            echo json_encode(['success' => true, 'available' => false, 'error' => 'No API key configured']);
            exit();
        }
    }

    // Test with a minimal Places API (New) Text Search request
    // Use a known NZ location to verify the key works
    $test_url = 'https://places.googleapis.com/v1/places:searchText';
    $payload = json_encode([
        'textQuery' => 'Auckland',
        'maxResultCount' => 1,
    ]);

    $ch = curl_init($test_url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'X-Goog-Api-Key: ' . $api_key,
            'X-Goog-FieldMask: places.id,places.displayName',
        ],
    ]);

    $resp      = curl_exec($ch);
    $err       = curl_errno($ch);
    $code      = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $curl_err  = curl_error($ch);
    curl_close($ch);

    $available = ($err === 0 && $code >= 200 && $code < 300);

    $result = [
        'success'   => true,
        'available' => $available,
        'http_code' => $code,
    ];

    if (!$available) {
        if ($err !== 0) {
            $result['error'] = 'cURL error: ' . $curl_err;
        } else {
            $body = json_decode($resp, true);
            $result['error'] = 'Connection failed (HTTP ' . $code . ')';
            if (isset($body['error']['message'])) {
                $result['error'] .= ': ' . $body['error']['message'];
            } elseif (isset($body['error']['status'])) {
                $result['error'] .= ' [' . $body['error']['status'] . ']';
            }
        }
    }

    echo json_encode($result);

} catch (Exception $e) {
    echo json_encode([
        'success'   => true,
        'available' => false,
        'error'     => $e->getMessage(),
    ]);
}
