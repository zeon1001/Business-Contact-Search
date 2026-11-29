<?php
/**
 * API endpoint: GET /api/businesses/tooltip
 * Returns lightweight business data for the hover tooltip card.
 *
 * Params: nzbn (required)
 * Returns: { success, business: { name, address, postcode, geocode, website, classification, summary, has_logo, directors } }
 */

header('Content-Type: application/json');

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../models/PageSession.php';

    $nzbn = isset($_GET['nzbn']) ? trim($_GET['nzbn']) : '';
    $gmId = isset($_GET['gm_id']) ? trim($_GET['gm_id']) : '';
    $type = isset($_GET['type']) ? trim($_GET['type']) : '';

    // Determine which lookup to perform
    $isGM = $gmId !== '' || $type === 'Google Maps';
    $id   = $isGM ? $gmId : $nzbn;

    if ($id === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'nzbn or gm_id is required']);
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
        throw new Exception("Database connection failed: " . $mysqli->connect_error);
    }

    if ($isGM) {
        // Google Maps entity tooltip
        $sql = PageSession::sqlPrefix() . "
            SELECT
                g.id,
                g.name,
                CONCAT_WS(', ', NULLIF(g.unit_suite,''), NULLIF(g.street_address,''), NULLIF(g.suburb,''), NULLIF(g.city,'')) AS address,
                g.post_code,
                CASE WHEN g.geocode IS NOT NULL
                    THEN CONCAT(ST_Y(g.geocode), ',', ST_X(g.geocode))
                    ELSE NULL
                END as geocode,
                g.website,
                g.primary_industry as classification,
                g.phone,
                g.rating_virtual as rating,
                (SELECT wd.Summary FROM WebsiteDownload wd WHERE wd.GoogleMapsEntitiesId = g.id COLLATE utf8mb4_unicode_ci AND wd.Type = 'Google Maps' AND wd.Summary IS NOT NULL AND wd.Summary <> '' LIMIT 1) as summary,
                (SELECT CASE WHEN wd2.Logo IS NOT NULL AND LENGTH(wd2.Logo) > 0 THEN 1 ELSE 0 END FROM WebsiteDownload wd2 WHERE wd2.GoogleMapsEntitiesId = g.id COLLATE utf8mb4_unicode_ci AND wd2.Type = 'Google Maps' LIMIT 1) as has_logo
            FROM google_maps_entities g
            WHERE g.id = ?
            LIMIT 1
        ";

        $stmt = $mysqli->prepare($sql);
        if (!$stmt) throw new Exception("SQL prepare failed: " . $mysqli->error);
        $stmt->bind_param('s', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $mysqli->close();

        if (!$row) {
            echo json_encode(['success' => true, 'business' => null]);
            exit();
        }

        echo json_encode([
            'success' => true,
            'business' => [
                'gm_id'          => $row['id'],
                'name'           => $row['name'],
                'address'        => $row['address'],
                'postcode'       => $row['post_code'],
                'geocode'        => $row['geocode'],
                'website'        => $row['website'],
                'classification' => $row['classification'],
                'summary'        => $row['summary'],
                'has_logo'       => (bool)$row['has_logo'],
                'phone'          => $row['phone'],
                'rating'         => $row['rating'],
            ],
        ], JSON_UNESCAPED_UNICODE);

    } else {
        // Companies Office (NZBN) tooltip
        $sql = PageSession::sqlPrefix() . "
            SELECT
                a.NZBN,
                a.ENTITYNAME,
                CONCAT_WS(', ', NULLIF(a.ADDRESS1,''), NULLIF(a.ADDRESS2,''), NULLIF(a.ADDRESS3,''), NULLIF(a.ADDRESS4,'')) AS address,
                a.POSTCODE,
                CASE WHEN a.geocode IS NOT NULL
                    THEN CONCAT(ST_Y(a.geocode), ',', ST_X(a.geocode))
                    ELSE NULL
                END as geocode,
                (SELECT w.WEBSITE FROM nzbn_websites w WHERE w.NZBN = a.NZBN LIMIT 1) as website,
                bic.CLASSIFICATION as classification,
                (SELECT wd.Summary FROM WebsiteDownload wd WHERE wd.NZBN = a.NZBN AND wd.Type = 'Companies Office' AND wd.Summary IS NOT NULL AND wd.Summary <> '' LIMIT 1) as summary,
                (SELECT CASE WHEN wd2.Logo IS NOT NULL AND LENGTH(wd2.Logo) > 0 THEN 1 ELSE 0 END FROM WebsiteDownload wd2 WHERE wd2.NZBN = a.NZBN AND wd2.Type = 'Companies Office' LIMIT 1) as has_logo,
                GROUP_CONCAT(
                    DISTINCT CONCAT(COALESCE(d.FIRSTNAME,''), ' ', COALESCE(d.LASTNAME,''))
                    ORDER BY d.LASTNAME, d.FIRSTNAME
                    SEPARATOR ', '
                ) as directors
            FROM nzbn_registered_office_address a
            LEFT JOIN nzbn_bic bic ON a.NZBN = bic.NZBN
            LEFT JOIN nzbn_director d ON a.NZBN = d.NZBN
            WHERE a.NZBN = ?
            GROUP BY a.NZBN
            LIMIT 1
        ";

        $stmt = $mysqli->prepare($sql);
        if (!$stmt) throw new Exception("SQL prepare failed: " . $mysqli->error);
        $stmt->bind_param('s', $nzbn);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $mysqli->close();

        if (!$row) {
            echo json_encode(['success' => true, 'business' => null]);
            exit();
        }

        echo json_encode([
            'success' => true,
            'business' => [
                'nzbn'           => $row['NZBN'],
                'name'           => $row['ENTITYNAME'],
                'address'        => $row['address'],
                'postcode'       => $row['POSTCODE'],
                'geocode'        => $row['geocode'],
                'website'        => $row['website'],
                'classification' => $row['classification'],
                'summary'        => $row['summary'],
                'has_logo'       => (bool)$row['has_logo'],
                'directors'      => $row['directors'],
            ],
        ], JSON_UNESCAPED_UNICODE);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
