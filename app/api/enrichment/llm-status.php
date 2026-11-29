<?php
/**
 * API endpoint: GET /api/enrichment/llm-status
 * Checks if the configured LLM server is reachable.
 * Optionally accepts ?provider=0 to select provider index (default 0).
 * Returns { success: true, available: bool, model: string, rate_limit: int }
 */

header('Content-Type: application/json');

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';

    $providerIdx = isset($_GET['provider']) ? (int)$_GET['provider'] : 0;
    $providers = $config['llm']['providers'] ?? [];

    if (!isset($providers[$providerIdx])) {
        echo json_encode([
            'success'   => true,
            'available' => false,
            'model'     => '',
            'rate_limit' => 180,
            'error'     => 'Provider index not found',
        ]);
        exit();
    }

    $provider = $providers[$providerIdx];

    // Derive /v1/models URL from the chat completions URL
    $modelsUrl = preg_replace('#/chat/completions$#', '/models', $provider['url']);

    $ch = curl_init($modelsUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $provider['token'],
        ],
    ]);
    $resp = curl_exec($ch);
    $err  = curl_errno($ch);
    $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    $available = false;
    if ($err === 0 && $code >= 200 && $code < 400 && $resp !== false) {
        $json = json_decode($resp, true);
        if (is_array($json)) {
            $available = true;
        }
    }

    echo json_encode([
        'success'    => true,
        'available'  => $available,
        'model'      => $provider['model'] ?? '',
        'rate_limit' => $provider['rate_limit'] ?? 180,
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success'    => true,
        'available'  => false,
        'model'      => '',
        'rate_limit' => 180,
    ]);
}
