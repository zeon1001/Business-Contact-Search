<?php
/**
 * API endpoint: GET /api/businesses/logo?id=<id>&type=<type>
 * Returns the logo image (PNG) for a business from the WebsiteDownload table.
 * Also supports legacy ?nzbn=<nzbn> parameter (defaults to Companies Office type).
 */

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../models/PageSession.php';

    // Support both new 'id' param and legacy 'nzbn' param
    $id = isset($_GET['id']) ? trim($_GET['id']) : (isset($_GET['nzbn']) ? trim($_GET['nzbn']) : '');
    $type = isset($_GET['type']) ? trim($_GET['type']) : 'Companies Office';

    if ($id === '') {
        http_response_code(400);
        exit();
    }

    $mysqli = new mysqli(
        $config['database']['host'],
        $config['database']['user'],
        $config['database']['pass'],
        $config['database']['db'],
        $config['database']['port']
    );

    if ($mysqli->connect_errno) {
        http_response_code(500);
        exit();
    }

    $idCol = $type === 'Google Maps' ? 'GoogleMapsEntitiesId' : 'NZBN';
    $stmt = $mysqli->prepare(
        PageSession::sqlPrefix() . "SELECT Logo FROM WebsiteDownload WHERE $idCol = ? AND Type = ? AND Logo IS NOT NULL AND LENGTH(Logo) > 0 LIMIT 1"
    );
    if (!$stmt) {
        http_response_code(500);
        exit();
    }

    $stmt->bind_param("ss", $id, $type);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    $mysqli->close();

    if (!$row || empty($row['Logo'])) {
        http_response_code(404);
        exit();
    }

    header('Content-Type: image/png');
    header('Cache-Control: public, max-age=86400');
    echo $row['Logo'];

} catch (Exception $e) {
    http_response_code(500);
}
