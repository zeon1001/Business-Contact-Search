<?php
/**
 * API endpoint: GET /api/enrichment/stats
 * Returns geocoding statistics:
 *   - total businesses
 *   - geocoded count (valid lat,lon)
 *   - ungeocodable count (geocode = 'N/A', meaning attempted but failed permanently)
 *   - pending count (geocode IS NULL or empty, never attempted)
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

    $totalResult = $mysqli->query(PageSession::sqlPrefix() . "SELECT COUNT(*) as total FROM nzbn_registered_office_address");
    $total = (int)$totalResult->fetch_assoc()['total'];

    // Successfully geocoded (has a valid geometry value)
    $geocodedResult = $mysqli->query(PageSession::sqlPrefix() . "
        SELECT COUNT(*) as geocoded
        FROM nzbn_registered_office_address
        WHERE geocode IS NOT NULL
    ");
    $geocoded = (int)$geocodedResult->fetch_assoc()['geocoded'];

    // Ungeocodable (attempted but address cannot be resolved)
    $ungeocodableResult = $mysqli->query(PageSession::sqlPrefix() . "
        SELECT COUNT(*) as ungeocodable
        FROM nzbn_registered_office_address
        WHERE geocode_failed = 1
    ");
    $ungeocodable = (int)$ungeocodableResult->fetch_assoc()['ungeocodable'];

    // Pending (never attempted: NULL or empty string)
    $pending = $total - $geocoded - $ungeocodable;

    $mysqli->close();

    $geocodedPct = $total > 0 ? round(($geocoded / $total) * 100, 1) : 0;
    $ungeocodablePct = $total > 0 ? round(($ungeocodable / $total) * 100, 1) : 0;

    echo json_encode([
        'success'          => true,
        'total'            => $total,
        'geocoded'         => $geocoded,
        'percentage'       => $geocodedPct,
        'ungeocodable'     => $ungeocodable,
        'ungeocodable_pct' => $ungeocodablePct,
        'pending'          => $pending,
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
