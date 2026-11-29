<?php
/**
 * API endpoint: POST /api/config/test-apollo
 * Tests Apollo.io API connectivity.
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $apikey   = $input['apikey'] ?? '';
    $base_url = rtrim($input['base_url'] ?? 'https://api.apollo.io/v1', '/');

    if (empty($apikey)) {
        echo json_encode(['success' => true, 'available' => false, 'error' => 'No API key provided']);
        exit();
    }

    // If key is masked, use existing config value
    if (is_string($apikey) && preg_match('/^\*{4,}/', $apikey)) {
        $config = require __DIR__ . '/../../../config/bootstrap.php';
        $apikey = $config['apollo']['apikey'] ?? '';
        if (empty($apikey)) {
            echo json_encode(['success' => true, 'available' => false, 'error' => 'No API key configured']);
            exit();
        }
    }

    $ch = curl_init($base_url . '/auth/health');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_HTTPGET        => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Cache-Control: no-cache',
            'X-Api-Key: ' . $apikey,
        ],
    ]);
    $resp = curl_exec($ch);
    $err  = curl_errno($ch);
    $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);

    $available = ($err === 0 && $code >= 200 && $code < 400);

    $result = [
        'success'   => true,
        'available' => $available,
        'http_code' => $code,
    ];

    if (!$available) {
        if ($err !== 0) {
            $result['error'] = 'cURL error: ' . $curl_error;
        } else {
            $body = json_decode($resp, true);
            $result['error'] = 'Connection failed (HTTP ' . $code . ')';
            if (isset($body['message'])) {
                $result['error'] .= ': ' . $body['message'];
            }
        }
    }

    echo json_encode($result);

} catch (Exception $e) {
    echo json_encode([
        'success'   => true,
        'available' => false,
    ]);
}
