<?php
/**
 * API endpoint: POST /api/apollo/resync-search
 * Search businesses in a list that have been people-synced (for re-sync selection).
 * Returns: businesses with people counts and enrichment counts.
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
    $listId = isset($input['list_id']) ? (int)$input['list_id'] : 0;
    $search = isset($input['search']) ? trim($input['search']) : '';

    if ($listId <= 0) {
        throw new Exception("List ID is required");
    }
    if (strlen($search) < 2) {
        echo json_encode(['success' => true, 'businesses' => []]);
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

    $like = '%' . $search . '%';

    // Determine data source for this list
    $dsStmt = $mysqli->prepare(PageSession::sqlPrefix() . "SELECT DataSource FROM BusinessDirectoryList WHERE Id = ?");
    if (!$dsStmt) throw new Exception("SQL prepare failed: " . $mysqli->error);
    $dsStmt->bind_param("i", $listId);
    $dsStmt->execute();
    $dsRow = $dsStmt->get_result()->fetch_assoc();
    $dsStmt->close();
    $dataSource = $dsRow['DataSource'] ?? 'Companies Office';

    if ($dataSource === 'Google Maps') {
        $stmt = $mysqli->prepare(PageSession::sqlPrefix() . "
            SELECT bdlb.Id, bdlb.GoogleMapsId AS NZBN, bdlb.DirectoryId, bdlb.DirectoryGeneralOrganizationId,
                   bdlb.TimeLastPeopleSync,
                   g.name AS ENTITYNAME,
                   CONCAT_WS(', ', NULLIF(g.unit_suite,''), g.street_address) AS ADDRESS1,
                   g.suburb AS ADDRESS2, g.city AS ADDRESS3, '' AS ADDRESS4, g.post_code AS POSTCODE,
                   (SELECT COUNT(*) FROM BusinessDirectoryListApolloPeople p WHERE p.BusinessDirectoryListBusinessId = bdlb.Id) AS people_count,
                   (SELECT COUNT(*) FROM BusinessDirectoryListApolloPeople p WHERE p.BusinessDirectoryListBusinessId = bdlb.Id AND p.TimeEnriched IS NOT NULL) AS enriched_count
            FROM BusinessDirectoryListBusiness bdlb
            JOIN google_maps_entities g ON g.id = bdlb.GoogleMapsId COLLATE utf8mb4_unicode_ci
            WHERE bdlb.BusinessDirectoryListId = ?
              AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
              AND bdlb.DirectoryId IS NOT NULL AND bdlb.DirectoryId <> ''
              AND g.name LIKE ?
            ORDER BY g.name ASC
            LIMIT 20
        ");
    } else {
        $stmt = $mysqli->prepare(PageSession::sqlPrefix() . "
            SELECT bdlb.Id, bdlb.NZBN, bdlb.DirectoryId, bdlb.DirectoryGeneralOrganizationId,
                   bdlb.TimeLastPeopleSync,
                   a.ENTITYNAME,
                   a.ADDRESS1, a.ADDRESS2, a.ADDRESS3, a.ADDRESS4, a.POSTCODE,
                   (SELECT COUNT(*) FROM BusinessDirectoryListApolloPeople p WHERE p.BusinessDirectoryListBusinessId = bdlb.Id) AS people_count,
                   (SELECT COUNT(*) FROM BusinessDirectoryListApolloPeople p WHERE p.BusinessDirectoryListBusinessId = bdlb.Id AND p.TimeEnriched IS NOT NULL) AS enriched_count
            FROM BusinessDirectoryListBusiness bdlb
            JOIN nzbn_registered_office_address a ON a.NZBN = CAST(bdlb.NZBN AS UNSIGNED)
            WHERE bdlb.BusinessDirectoryListId = ?
              AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
              AND bdlb.DirectoryId IS NOT NULL AND bdlb.DirectoryId <> ''
              AND a.ENTITYNAME LIKE ?
            ORDER BY a.ENTITYNAME ASC
            LIMIT 20
        ");
    }
    if (!$stmt) {
        throw new Exception("SQL prepare failed: " . $mysqli->error);
    }

    $stmt->bind_param("is", $listId, $like);
    if (!$stmt->execute()) {
        throw new Exception("Query failed: " . $stmt->error);
    }

    $result = $stmt->get_result();
    $businesses = [];
    while ($row = $result->fetch_assoc()) {
        $addressParts = array_filter([$row['ADDRESS1'], $row['ADDRESS2'], $row['ADDRESS3'], $row['ADDRESS4']]);
        $businesses[] = [
            'bdlb_id'         => (int)$row['Id'],
            'nzbn'            => $row['NZBN'],
            'apollo_id'       => $row['DirectoryId'],
            'organization_id' => $row['DirectoryGeneralOrganizationId'],
            'business_name'   => mb_convert_encoding($row['ENTITYNAME'], 'UTF-8', 'UTF-8'),
            'address'         => implode(', ', $addressParts),
            'postcode'        => $row['POSTCODE'],
            'people_count'    => (int)$row['people_count'],
            'enriched_count'  => (int)$row['enriched_count'],
            'last_synced'     => $row['TimeLastPeopleSync'],
        ];
    }
    $stmt->close();
    $mysqli->close();

    echo json_encode(['success' => true, 'businesses' => $businesses], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
