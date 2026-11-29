<?php
/**
 * API endpoint: POST /api/config/save
 * Saves configuration to config.php.
 * Masked values (starting with ****) are preserved from existing config.
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input || !isset($input['config'])) {
        throw new Exception('Invalid request body');
    }

    $container = getenv('APP_CONTAINER') === '1';
    if ($container) require_once __DIR__ . '/../../models/ContainerSettings.php';
    $configPath = $container ? ContainerSettings::path() : __DIR__ . '/../../../config/config.php';
    if (!$container && (!is_file($configPath) || !is_writable($configPath))) {
        throw new Exception('The web server cannot write config/config.php. Check the file permissions for the PHP/web-server account.');
    }

    $newConfig = $input['config'];
    $existingConfig = require __DIR__ . '/../../../config/bootstrap.php';

    // Preserve masked sensitive values from existing config
    $newConfig = preserveMaskedValues($newConfig, $existingConfig);

    // Merge: keep existing sections not present in new config (e.g. upload, website_enrichment)
    $merged = array_replace_recursive($existingConfig, $newConfig);

    // LLM providers should be replaced entirely, not merged
    if (isset($newConfig['llm']['providers'])) {
        $merged['llm']['providers'] = $newConfig['llm']['providers'];
    }

    if ($container) {
        ContainerSettings::save($merged);
    } else {
        // Preserve the existing Settings workflow for non-container installations.
        $backupPath = $configPath . '.bak.' . date('YmdHis');
        copy($configPath, $backupPath);
        $phpCode = generateConfigPhp($merged, $configPath);
        if (file_put_contents($configPath, $phpCode) === false) {
            throw new Exception('Failed to write config file');
        }
        if (function_exists('opcache_invalidate')) opcache_invalidate($configPath, true);
    }

    echo json_encode(['success' => true, 'message' => 'Configuration saved']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

function isMasked($value) {
    if (!is_string($value) || $value === '') return false;
    return $value[0] === '*';
}

function preserveMaskedValues($new, $existing) {
    if (isset($new['browser']['token']) && isMasked($new['browser']['token'])) {
        $new['browser']['token'] = $existing['browser']['token'] ?? '';
    }
    // Database password
    if (isset($new['database']['pass']) && isMasked($new['database']['pass'])) {
        $new['database']['pass'] = $existing['database']['pass'] ?? '';
    }

    // Apollo API key
    if (isset($new['apollo']['apikey']) && isMasked($new['apollo']['apikey'])) {
        $new['apollo']['apikey'] = $existing['apollo']['apikey'] ?? '';
    }

    // Google Places API key
    if (isset($new['google_places']['api_key']) && isMasked($new['google_places']['api_key'])) {
        $new['google_places']['api_key'] = $existing['google_places']['api_key'] ?? '';
    }

    // OSM password
    if (isset($new['osm']['pass']) && isMasked($new['osm']['pass'])) {
        $new['osm']['pass'] = $existing['osm']['pass'] ?? '';
    }

    // LLM provider tokens
    if (isset($new['llm']['providers'])) {
        foreach ($new['llm']['providers'] as $i => &$provider) {
            if (isset($provider['token']) && isMasked($provider['token'])) {
                $provider['token'] = $existing['llm']['providers'][$i]['token'] ?? '';
            }
        }
        unset($provider);
    }

    return $new;
}

function generateConfigPhp($config, $configPath) {
    $configDir = dirname(realpath($configPath));

    // Path keys that should use __DIR__ . '/...' syntax
    $pathMap = [
        'upload.kml_dir' => '/../uploads/kml',
        'upload.logo_dir' => '/../uploads/logos',
        'website_download.download_path' => null, // compute relative
        'website_enrichment.website_dir' => null,  // compute relative
    ];

    // Extract path values and replace with placeholders
    $pathReplacements = [];
    foreach ($pathMap as $dotKey => $defaultRelative) {
        $parts = explode('.', $dotKey);
        $section = $parts[0];
        $key = $parts[1];

        if (!isset($config[$section][$key])) continue;

        $absPath = $config[$section][$key];
        $placeholder = '___PATH_' . strtoupper($section . '_' . $key) . '___';

        // Compute relative path from config dir
        if ($defaultRelative === null) {
            $realAbs = realpath($absPath);
            if ($realAbs !== false) {
                $relative = computeRelativePath($configDir, $realAbs);
            } else {
                $relative = computeRelativePath($configDir, $absPath);
            }
        } else {
            $relative = $defaultRelative;
        }

        $pathReplacements[$placeholder] = "__DIR__ . '/" . ltrim($relative, '/') . "'";
        $config[$section][$key] = $placeholder;
    }

    // Generate PHP code
    $exported = var_export($config, true);

    // Replace path placeholders with __DIR__ expressions
    foreach ($pathReplacements as $placeholder => $replacement) {
        $exported = str_replace("'" . $placeholder . "'", $replacement, $exported);
    }

    // Clean up var_export formatting
    $exported = preg_replace('/array \(/', '[', $exported);
    $exported = preg_replace('/\)$/', ']', $exported);
    $exported = preg_replace('/\)(\s*,)/', ']$1', $exported);
    $exported = preg_replace('/\)(\s*\])/', ']$1', $exported);

    // Fix remaining unmatched closing parens from array()
    $exported = str_replace(')', ']', $exported);

    // Fix numeric keys to be cleaner
    $exported = preg_replace('/(\s+)\d+ => /', '$1', $exported);

    $php = "<?php\n";
    $php .= "/**\n";
    $php .= " * Business Contact Search - Configuration File\n";
    $php .= " * Store all credentials and environment variables here\n";
    $php .= " */\n\n";
    $php .= "return " . $exported . ";\n";

    return $php;
}

function computeRelativePath($from, $to) {
    // Normalize separators
    $from = str_replace('\\', '/', rtrim($from, '/\\'));
    $to = str_replace('\\', '/', rtrim($to, '/\\'));

    $fromParts = explode('/', $from);
    $toParts = explode('/', $to);

    // Find common prefix
    $common = 0;
    $max = min(count($fromParts), count($toParts));
    for ($i = 0; $i < $max; $i++) {
        if (strcasecmp($fromParts[$i], $toParts[$i]) === 0) {
            $common++;
        } else {
            break;
        }
    }

    // Build relative path
    $ups = count($fromParts) - $common;
    $relative = str_repeat('../', $ups) . implode('/', array_slice($toParts, $common));

    return $relative;
}
