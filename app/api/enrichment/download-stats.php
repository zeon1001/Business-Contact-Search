<?php
/**
 * API endpoint: GET /api/enrichment/download-stats
 * Returns website download statistics with per-type breakdown.
 *
 * Query params:
 *   type - (optional) 'Companies Office' or 'Google Maps'. If omitted returns combined stats.
 *
 * Response includes:
 *   - total businesses with websites
 *   - downloaded count (Filename <> 'N/A')
 *   - failed count (Filename = 'N/A')
 *   - pending count (not yet attempted)
 *   - per-type breakdown (companies_office, google_maps)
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

    $requestedType = isset($_GET['type']) ? trim($_GET['type']) : '';

    /**
     * Helper: get stats for a specific type.
     */
    function getTypeStats(mysqli $mysqli, string $type): array {
        if ($type === 'Companies Office') {
            // Total businesses with valid websites (Companies Office source)
            $totalResult = $mysqli->query(PageSession::sqlPrefix() . "
                SELECT COUNT(*) as total
                FROM nzbn_websites
                WHERE WEBSITE IS NOT NULL AND WEBSITE <> 'No website'
            ");
        } else {
            // Google Maps: total entities with valid websites
            $totalResult = $mysqli->query(PageSession::sqlPrefix() . "
                SELECT COUNT(*) as total
                FROM google_maps_entities
                WHERE website IS NOT NULL AND website <> ''
            ");
        }
        $total = (int)$totalResult->fetch_assoc()['total'];

        // Successfully downloaded
        $stmt = $mysqli->prepare(PageSession::sqlPrefix() . "
            SELECT COUNT(*) as downloaded
            FROM WebsiteDownload
            WHERE Type = ? AND Filename IS NOT NULL AND Filename <> 'N/A' AND Filename <> 'PENDING'
        ");
        $stmt->bind_param('s', $type);
        $stmt->execute();
        $downloaded = (int)$stmt->get_result()->fetch_assoc()['downloaded'];
        $stmt->close();

        // Failed downloads
        $stmt = $mysqli->prepare(PageSession::sqlPrefix() . "
            SELECT COUNT(*) as failed
            FROM WebsiteDownload
            WHERE Type = ? AND Filename = 'N/A'
        ");
        $stmt->bind_param('s', $type);
        $stmt->execute();
        $failed = (int)$stmt->get_result()->fetch_assoc()['failed'];
        $stmt->close();

        $pending = $total - $downloaded - $failed;
        $percentage = $total > 0 ? round(($downloaded / $total) * 100, 1) : 0;
        $failedPct = $total > 0 ? round(($failed / $total) * 100, 1) : 0;

        return [
            'total'      => $total,
            'downloaded' => $downloaded,
            'failed'     => $failed,
            'failed_pct' => $failedPct,
            'pending'    => $pending,
            'percentage' => $percentage,
        ];
    }

    // If a specific type is requested, return just that type's stats
    if ($requestedType !== '') {
        $stats = getTypeStats($mysqli, $requestedType);
        $mysqli->close();

        echo json_encode(array_merge(['success' => true], $stats), JSON_UNESCAPED_UNICODE);
        exit();
    }

    // Otherwise return combined stats with per-type breakdown
    $co = getTypeStats($mysqli, 'Companies Office');
    $gm = getTypeStats($mysqli, 'Google Maps');

    $total      = $co['total'] + $gm['total'];
    $downloaded = $co['downloaded'] + $gm['downloaded'];
    $failed     = $co['failed'] + $gm['failed'];
    $pending    = $total - $downloaded - $failed;
    $percentage = $total > 0 ? round(($downloaded / $total) * 100, 1) : 0;
    $failedPct  = $total > 0 ? round(($failed / $total) * 100, 1) : 0;

    $mysqli->close();

    echo json_encode([
        'success'          => true,
        'total'            => $total,
        'downloaded'       => $downloaded,
        'failed'           => $failed,
        'failed_pct'       => $failedPct,
        'pending'          => $pending,
        'percentage'       => $percentage,
        'companies_office' => $co,
        'google_maps'      => $gm,
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
