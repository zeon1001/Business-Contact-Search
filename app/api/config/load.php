<?php
/**
 * API endpoint: GET /api/config/load
 * Returns current configuration with passwords/tokens masked.
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';

    $masked = $config;

    // Mask sensitive values
    $masked['database']['pass'] = maskValue($config['database']['pass']);
    $masked['apollo']['apikey'] = maskValue($config['apollo']['apikey']);
    if (isset($masked['browser']['token'])) {
        $masked['browser']['token'] = maskValue($config['browser']['token']);
    }
    if (isset($masked['google_places']['api_key'])) {
        $masked['google_places']['api_key'] = maskValue($config['google_places']['api_key']);
    }
    if (isset($masked['osm']['pass'])) {
        $masked['osm']['pass'] = maskValue($config['osm']['pass']);
    }

    if (isset($masked['llm']['providers'])) {
        foreach ($masked['llm']['providers'] as $i => &$provider) {
            $provider['token'] = maskValue($provider['token']);
        }
        unset($provider);
    }

    // Resolve __DIR__-relative paths to absolute for display
    $pathKeys = [
        ['upload', 'kml_dir'],
        ['upload', 'logo_dir'],
        ['website_download', 'download_path'],
        ['website_enrichment', 'website_dir'],
    ];
    foreach ($pathKeys as $keys) {
        $section = $keys[0];
        $key = $keys[1];
        if (isset($masked[$section][$key])) {
            $resolved = realpath($config[$section][$key]);
            $masked[$section][$key] = $resolved !== false ? $resolved : $config[$section][$key];
        }
    }

    $container = getenv('APP_CONTAINER') === '1';
    $configPath = $container ? ContainerSettings::path() : __DIR__ . '/../../../config/config.php';
    echo json_encode([
        'success' => true,
        'config' => $masked,
        'config_writable' => $container ? is_writable(dirname($configPath)) : is_writable($configPath),
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

function maskValue($val) {
    if (empty($val)) return '';
    $len = strlen($val);
    if ($len <= 5) return str_repeat('*', $len);
    return str_repeat('*', $len - 5) . substr($val, -5);
}
