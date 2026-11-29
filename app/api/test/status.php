<?php
/**
 * API test endpoint
 * Verify database connection and business count
 */

header('Content-Type: application/json');

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../models/PageSession.php';

    $mysqli = new mysqli(
        $config['database']['host'],
        $config['database']['user'],
        $config['database']['pass'],
        $config['database']['db'],
        $config['database']['port']
    );

    if ($mysqli->connect_errno) {
        throw new Exception("Database connection failed: " . $mysqli->connect_error);
    }

    // Get count of geocoded businesses
    $sql = "
        SELECT COUNT(*) as total
        FROM nzbn_registered_office_address
        WHERE geocode IS NOT NULL
    ";

    $result = $mysqli->query(PageSession::sqlPrefix() . $sql);
    if (!$result) {
        throw new Exception("Query failed: " . $mysqli->error);
    }

    $row = $result->fetch_assoc();
    $total_businesses = $row['total'];

    // Get count with enrichment data
    $sql2 = "
        SELECT COUNT(DISTINCT a.NZBN) as enriched
        FROM nzbn_registered_office_address a
        INNER JOIN WebsiteDownload w ON a.NZBN = w.NZBN AND w.Type = 'Companies Office'
        WHERE a.geocode IS NOT NULL
    ";

    $result2 = $mysqli->query(PageSession::sqlPrefix() . $sql2);
    $row2 = $result2->fetch_assoc();
    $enriched_businesses = $row2['enriched'];

    $mysqli->close();

    echo json_encode([
        'success' => true,
        'database' => $config['database']['db'],
        'host' => $config['database']['host'],
        'total_geocoded_businesses' => $total_businesses,
        'enriched_businesses' => $enriched_businesses,
        'message' => 'Database connection successful!'
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
