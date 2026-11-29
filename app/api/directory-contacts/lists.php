<?php
/**
 * API endpoint: GET /api/directory-contacts/lists
 * Lightweight listing of directory lists for the contacts page dropdown.
 * Skips the expensive ST_Contains candidate count from the main directory-lists/list endpoint.
 * Returns list metadata, polygon coordinates, and people sync stats.
 */

header('Content-Type: application/json');

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../models/PageSession.php';
    require_once __DIR__ . '/../../models/Map.php';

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

    $sql = PageSession::sqlPrefix() . "
        SELECT
            bdl.Id,
            bdl.Name,
            bdl.DataSource,
            bdl.TimeCreated,
            bdl.TimeLastSync,
            bd.Name AS DirectoryName,
            m.name AS MapName,
            m.coordinates AS MapCoordinates,
            (SELECT COUNT(*) FROM BusinessDirectoryListBusiness bdlb
             WHERE bdlb.BusinessDirectoryListId = bdl.Id AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)) AS BusinessCount,
            (SELECT COUNT(*) FROM BusinessDirectoryListBusiness bdlb
             WHERE bdlb.BusinessDirectoryListId = bdl.Id AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
               AND bdlb.DirectoryId IS NOT NULL AND bdlb.DirectoryId <> '') AS ApolloCount,
            (SELECT COUNT(*) FROM BusinessDirectoryListApolloPeople p
             JOIN BusinessDirectoryListBusiness bdlb2 ON p.BusinessDirectoryListBusinessId = bdlb2.Id
             WHERE bdlb2.BusinessDirectoryListId = bdl.Id AND (bdlb2.Deleted = 0 OR bdlb2.Deleted IS NULL)) AS PeopleCount
        FROM BusinessDirectoryList bdl
        JOIN BusinessDirectory bd ON bdl.BusinessDirectoryId = bd.Id
        JOIN maps m ON bdl.MapId = m.id
        ORDER BY bdl.Name ASC
    ";

    $result = $mysqli->query($sql);
    if (!$result) {
        throw new Exception("Query failed: " . $mysqli->error);
    }

    $mapModel = new Map($config);
    $lists = [];

    while ($row = $result->fetch_assoc()) {
        $polygon = [];
        try {
            $polygon = $mapModel->parseKmlCoordinates($row['MapCoordinates']);
        } catch (Exception $e) {
            // Skip invalid KML
        }

        $lists[] = [
            'id'              => (int)$row['Id'],
            'name'            => $row['Name'],
            'data_source'     => $row['DataSource'],
            'directory_name'  => $row['DirectoryName'],
            'map_name'        => $row['MapName'],
            'time_created'    => $row['TimeCreated'],
            'polygon'         => $polygon,
            'business_count'  => (int)$row['BusinessCount'],
            'apollo_count'    => (int)$row['ApolloCount'],
            'people_count'    => (int)$row['PeopleCount'],
        ];
    }

    $mapModel->close();
    $mysqli->close();

    echo json_encode([
        'success' => true,
        'lists'   => $lists,
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
