<?php
/**
 * API endpoint: POST /api/directory-lists/no-people-with-website
 * Returns paginated businesses that have no people in Apollo but DO have a website.
 * Includes download and enrichment status from the WebsiteDownload table.
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../models/PageSession.php';

    $input = json_decode(file_get_contents('php://input'), true);
    $listId  = isset($input['list_id']) ? (int)$input['list_id'] : 0;
    $page    = isset($input['page']) ? max(1, (int)$input['page']) : 1;
    $perPage = isset($input['per_page']) ? max(1, min(500, (int)$input['per_page'])) : 50;
    $offset  = ($page - 1) * $perPage;
    $search  = isset($input['search']) ? trim($input['search']) : '';

    if ($listId <= 0) {
        throw new Exception("List ID is required");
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

    // Determine data source
    $dsStmt = $mysqli->prepare(PageSession::sqlPrefix() . "SELECT DataSource FROM BusinessDirectoryList WHERE Id = ?");
    if (!$dsStmt) throw new Exception("SQL prepare failed: " . $mysqli->error);
    $dsStmt->bind_param("i", $listId);
    $dsStmt->execute();
    $dsRow = $dsStmt->get_result()->fetch_assoc();
    $dsStmt->close();
    $dataSource = $dsRow['DataSource'] ?? 'Companies Office';
    $isGM = $dataSource === 'Google Maps';

    $baseWhere = "
        bdlb.BusinessDirectoryListId = ?
        AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
        AND bdlb.DirectoryId IS NOT NULL
        AND bdlb.DirectoryId <> ''
        AND bdlb.TimeLastPeopleSync IS NOT NULL
        AND NOT EXISTS (
            SELECT 1 FROM BusinessDirectoryListApolloPeople bdlap
            WHERE bdlap.BusinessDirectoryListBusinessId = bdlb.Id
        )
    ";

    $extraWhere = '';
    $bindTypes = 'i';
    $bindValues = [$listId];

    if ($isGM) {
        $fromJoins = "
            FROM BusinessDirectoryListBusiness bdlb
            JOIN google_maps_entities g ON g.id = bdlb.GoogleMapsId COLLATE utf8mb4_unicode_ci
            LEFT JOIN WebsiteDownload wd ON wd.GoogleMapsEntitiesId = CONVERT(bdlb.GoogleMapsId USING utf8mb3) COLLATE utf8mb3_bin AND wd.Type = 'Google Maps'
        ";
        $baseWhere .= " AND g.website IS NOT NULL AND g.website <> ''";

        if ($search !== '') {
            $words = preg_split('/\s+/', $search);
            foreach ($words as $word) {
                $like = '%' . $word . '%';
                $extraWhere .= " AND (g.name LIKE ? OR g.street_address LIKE ? OR g.suburb LIKE ? OR g.city LIKE ?)";
                $bindTypes .= 'ssss';
                $bindValues[] = $like;
                $bindValues[] = $like;
                $bindValues[] = $like;
                $bindValues[] = $like;
            }
        }
    } else {
        $fromJoins = "
            FROM BusinessDirectoryListBusiness bdlb
            JOIN nzbn_registered_office_address a ON a.NZBN = CAST(bdlb.NZBN AS UNSIGNED)
            JOIN nzbn_websites w ON w.NZBN = CAST(bdlb.NZBN AS UNSIGNED)
            LEFT JOIN WebsiteDownload wd ON wd.NZBN = CAST(bdlb.NZBN AS CHAR) AND wd.Type = 'Companies Office'
        ";

        if ($search !== '') {
            $words = preg_split('/\s+/', $search);
            foreach ($words as $word) {
                $like = '%' . $word . '%';
                $extraWhere .= " AND (a.ENTITYNAME LIKE ? OR a.ADDRESS1 LIKE ? OR a.ADDRESS2 LIKE ? OR a.ADDRESS3 LIKE ?)";
                $bindTypes .= 'ssss';
                $bindValues[] = $like;
                $bindValues[] = $like;
                $bindValues[] = $like;
                $bindValues[] = $like;
            }
        }
    }

    $fullWhere = $baseWhere . $extraWhere;

    // Count total
    $countSql = PageSession::sqlPrefix() . "SELECT COUNT(DISTINCT bdlb.Id) as cnt $fromJoins WHERE $fullWhere";
    $countStmt = $mysqli->prepare($countSql);
    if (!$countStmt) throw new Exception("SQL prepare failed: " . $mysqli->error);
    $countStmt->bind_param($bindTypes, ...$bindValues);
    if (!$countStmt->execute()) throw new Exception("Count query failed: " . $countStmt->error);
    $total = (int)$countStmt->get_result()->fetch_assoc()['cnt'];
    $countStmt->close();

    $totalPages = max(1, (int)ceil($total / $perPage));

    // Fetch page
    if ($isGM) {
        $selectCols = "
            bdlb.Id, bdlb.GoogleMapsId AS ref_id, bdlb.DirectoryId,
            g.name AS business_name,
            CONCAT_WS(', ', NULLIF(g.unit_suite,''), g.street_address) AS address1,
            g.suburb AS address2, g.city AS address3,
            g.post_code AS postcode,
            ST_Y(g.geocode) AS lat, ST_X(g.geocode) AS lng,
            g.website,
            CASE WHEN wd.Filename IS NOT NULL AND wd.Filename <> 'N/A' THEN 1 ELSE 0 END AS downloaded,
            CASE WHEN wd.Summary IS NOT NULL AND wd.Summary <> '' THEN 1 ELSE 0 END AS enriched
        ";
        $orderBy = "ORDER BY g.name ASC";
    } else {
        $selectCols = "
            bdlb.Id, bdlb.NZBN AS ref_id, bdlb.DirectoryId,
            a.ENTITYNAME AS business_name,
            a.ADDRESS1 AS address1, a.ADDRESS2 AS address2, a.ADDRESS3 AS address3,
            a.POSTCODE AS postcode,
            ST_Y(a.geocode) AS lat, ST_X(a.geocode) AS lng,
            w.WEBSITE AS website,
            CASE WHEN wd.Filename IS NOT NULL AND wd.Filename <> 'N/A' THEN 1 ELSE 0 END AS downloaded,
            CASE WHEN wd.Summary IS NOT NULL AND wd.Summary <> '' THEN 1 ELSE 0 END AS enriched
        ";
        $orderBy = "ORDER BY a.ENTITYNAME ASC";
    }

    $fetchSql = PageSession::sqlPrefix() . "
        SELECT $selectCols
        $fromJoins
        WHERE $fullWhere
        $orderBy
        LIMIT ? OFFSET ?
    ";
    $fetchBindTypes = $bindTypes . 'ii';
    $fetchBindValues = array_merge($bindValues, [$perPage, $offset]);

    $stmt = $mysqli->prepare($fetchSql);
    if (!$stmt) throw new Exception("SQL prepare failed: " . $mysqli->error);
    $stmt->bind_param($fetchBindTypes, ...$fetchBindValues);
    if (!$stmt->execute()) throw new Exception("Query failed: " . $stmt->error);

    $result = $stmt->get_result();
    $businesses = [];
    while ($row = $result->fetch_assoc()) {
        $addressParts = array_filter([$row['address1'], $row['address2'], $row['address3']]);

        $businesses[] = [
            'id'            => (int)$row['Id'],
            'ref_id'        => $row['ref_id'],
            'apollo_id'     => $row['DirectoryId'],
            'business_name' => mb_convert_encoding($row['business_name'], 'UTF-8', 'UTF-8'),
            'address'       => implode(', ', $addressParts),
            'postcode'      => $row['postcode'],
            'lat'           => $row['lat'] !== null ? (float)$row['lat'] : null,
            'lng'           => $row['lng'] !== null ? (float)$row['lng'] : null,
            'website'       => $row['website'],
            'downloaded'    => (bool)$row['downloaded'],
            'enriched'      => (bool)$row['enriched'],
        ];
    }
    $stmt->close();
    $mysqli->close();

    echo json_encode([
        'success'     => true,
        'total'       => $total,
        'page'        => $page,
        'per_page'    => $perPage,
        'total_pages' => $totalPages,
        'businesses'  => $businesses,
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
