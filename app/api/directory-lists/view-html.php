<?php
/**
 * API endpoint: GET /api/directory-lists/view-html?filename=GUID.html
 * Returns the raw HTML content of a downloaded website file.
 */

header('Content-Type: application/json');

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';

    $filename = isset($_GET['filename']) ? basename(trim($_GET['filename'])) : '';
    if (empty($filename) || !preg_match('/^[a-f0-9\-]+\.html$/i', $filename)) {
        throw new Exception("Invalid filename");
    }

    $weConfig = $config['website_enrichment'] ?? [];
    $websiteDir = $weConfig['website_dir'] ?? (__DIR__ . '/../../../data/website-downloads');
    $filePath = $websiteDir . DIRECTORY_SEPARATOR . $filename;

    if (!is_file($filePath)) {
        throw new Exception("File not found");
    }

    $html = @file_get_contents($filePath);
    if ($html === false) {
        throw new Exception("Cannot read file");
    }

    echo json_encode([
        'success' => true,
        'html'    => $html,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Exception $e) {
    http_response_code($e->getMessage() === 'File not found' ? 404 : 400);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
