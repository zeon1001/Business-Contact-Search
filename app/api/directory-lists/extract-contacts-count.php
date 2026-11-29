<?php
/**
 * API endpoint: GET /api/directory-lists/extract-contacts-count?id=N
 * Returns count of businesses pending contact extraction.
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../../models/PageSession.php';

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';

    $listId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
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
    if (!$dsRow) throw new Exception("List not found");
    $dataSource = $dsRow['DataSource'] ?? 'Companies Office';
    $isGM = $dataSource === 'Google Maps';

    if ($isGM) {
        $sql = PageSession::sqlPrefix() . "
            SELECT COUNT(*) as cnt
            FROM BusinessDirectoryListBusiness bdlb
            JOIN google_maps_entities g ON g.id = bdlb.GoogleMapsId COLLATE utf8mb4_unicode_ci
            JOIN WebsiteDownload wd ON wd.GoogleMapsEntitiesId = CONVERT(bdlb.GoogleMapsId USING utf8mb3) COLLATE utf8mb3_bin
                AND wd.Type = 'Google Maps'
                AND wd.Filename IS NOT NULL AND wd.Filename <> 'N/A'
            WHERE bdlb.BusinessDirectoryListId = ?
              AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
              AND NOT EXISTS (
                  SELECT 1 FROM BusinessAdditionalContacts bac
                  WHERE bac.gm_id = g.id
              )
        ";
    } else {
        $sql = PageSession::sqlPrefix() . "
            SELECT COUNT(*) as cnt
            FROM BusinessDirectoryListBusiness bdlb
            JOIN nzbn_registered_office_address a ON a.NZBN = CAST(bdlb.NZBN AS UNSIGNED)
            JOIN WebsiteDownload wd ON wd.NZBN = CAST(bdlb.NZBN AS CHAR) AND wd.Type = 'Companies Office'
                AND wd.Filename IS NOT NULL AND wd.Filename <> 'N/A'
            WHERE bdlb.BusinessDirectoryListId = ?
              AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
              AND NOT EXISTS (
                  SELECT 1 FROM BusinessAdditionalContacts bac
                  WHERE bac.co_nzbn = CAST(bdlb.NZBN AS UNSIGNED)
              )
        ";
    }

    $stmt = $mysqli->prepare($sql);
    if (!$stmt) throw new Exception("SQL prepare failed: " . $mysqli->error);
    $stmt->bind_param("i", $listId);
    if (!$stmt->execute()) throw new Exception("Query failed: " . $stmt->error);
    $count = (int)$stmt->get_result()->fetch_assoc()['cnt'];
    $stmt->close();
    $mysqli->close();

    echo json_encode(['success' => true, 'count' => $count]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
