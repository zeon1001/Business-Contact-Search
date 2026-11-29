<?php
/**
 * API endpoint: POST /api/config/test-llm
 * Tests LLM provider connectivity and returns available models.
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $url   = $input['url'] ?? '';
    $token = $input['token'] ?? '';

    if (empty($url)) {
        echo json_encode(['success' => true, 'available' => false, 'models' => [], 'error' => 'No URL provided']);
        exit();
    }

    // If token is masked, try to resolve from existing config
    if (is_string($token) && preg_match('/^\*{4,}/', $token) && isset($input['provider_index'])) {
        $config = require __DIR__ . '/../../../config/bootstrap.php';
        $idx = (int)$input['provider_index'];
        if (isset($config['llm']['providers'][$idx]['token'])) {
            $token = $config['llm']['providers'][$idx]['token'];
        }
    }

    // Derive /v1/models URL from the chat completions URL
    $modelsUrl = preg_replace('#/chat/completions$#', '/models', $url);

    $headers = ['Content-Type: application/json'];
    if (!empty($token)) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    $ch = curl_init($modelsUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_HTTPHEADER     => $headers,
    ]);
    $resp = curl_exec($ch);
    $err  = curl_errno($ch);
    $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    $available = false;
    $models = [];

    if ($err === 0 && $code >= 200 && $code < 400 && $resp !== false) {
        $json = json_decode($resp, true);
        if (is_array($json)) {
            $available = true;
            if (isset($json['data']) && is_array($json['data'])) {
                foreach ($json['data'] as $model) {
                    if (isset($model['id'])) {
                        $models[] = $model['id'];
                    }
                }
            }
            sort($models);
        }
    }

    echo json_encode([
        'success'   => true,
        'available' => $available,
        'models'    => array_values($models),
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success'   => true,
        'available' => false,
        'models'    => [],
    ]);
}
