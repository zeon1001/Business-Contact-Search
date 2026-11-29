<?php
/**
 * API endpoint: POST /api/config/test-map
 * Tests if the map tile server is reachable.
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $tileUrl = $input['url'] ?? '';

    if (empty($tileUrl)) {
        echo json_encode(['success' => true, 'available' => false, 'error' => 'No URL provided']);
        exit();
    }

    // Replace placeholders with valid NZ tile coordinates for test
    $testUrl = str_replace(
        ['{z}', '{x}', '{y}', '{s}'],
        ['5', '31', '19', 'a'],
        $tileUrl
    );

    $ch = curl_init($testUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_NOBODY         => true,
    ]);
    curl_exec($ch);
    $err  = curl_errno($ch);
    $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    echo json_encode([
        'success'   => true,
        'available' => ($err === 0 && $code >= 200 && $code < 400),
        'http_code' => $code,
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success'   => true,
        'available' => false,
    ]);
}
