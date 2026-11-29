<?php
/**
 * API endpoint: POST /api/directory-lists/no-people-businesses
 * Returns paginated businesses that have been people-synced but have zero people in Apollo.
 * Includes Google Maps linked website data via business_matches.
 * Supports search (freeform) and structured filters.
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
    $page = isset($input['page']) ? max(1, (int)$input['page']) : 1;
    $perPage = isset($input['per_page']) ? max(1, min(500, (int)$input['per_page'])) : 50;
    $offset = ($page - 1) * $perPage;
    $search = isset($input['search']) ? trim($input['search']) : '';
    $filters = isset($input['filters']) && is_array($input['filters']) ? $input['filters'] : [];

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

    // Determine data source for this list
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

    // Use 'a' as alias for whichever source table to keep filter logic consistent
    $extraWhere = '';
    $bindTypes = 'i';
    $bindValues = [$listId];

    // Freeform search — matches name or address
    if ($search !== '' && empty($filters)) {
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

    // Structured filters
    $allowedFilterFields = [
        'business_name' => 'a.ENTITYNAME',
        'address'       => null, // special: multi-column
        'gm_linked'     => null, // special: boolean (CO only)
        'has_website'   => null, // special: boolean
    ];

    foreach ($filters as $filter) {
        if (!isset($filter['field']) || !isset($filter['values']) || !is_array($filter['values']) || empty($filter['values'])) continue;
        $field = $filter['field'];
        if (!array_key_exists($field, $allowedFilterFields)) continue;

        if ($field === 'gm_linked') {
            if ($isGM) continue; // Not applicable for Google Maps lists
            $val = strtolower($filter['values'][0]);
            if ($val === 'yes') {
                $extraWhere .= " AND bm.id IS NOT NULL";
            } else {
                $extraWhere .= " AND bm.id IS NULL";
            }
        } elseif ($field === 'has_website') {
            $val = strtolower($filter['values'][0]);
            if ($isGM) {
                if ($val === 'yes') {
                    $extraWhere .= " AND a.WEBSITE IS NOT NULL AND a.WEBSITE <> ''";
                } else {
                    $extraWhere .= " AND (a.WEBSITE IS NULL OR a.WEBSITE = '')";
                }
            } else {
                if ($val === 'yes') {
                    $extraWhere .= " AND (w.WEBSITE IS NOT NULL OR g.website IS NOT NULL)";
                } else {
                    $extraWhere .= " AND (w.WEBSITE IS NULL AND (g.website IS NULL OR bm.id IS NULL))";
                }
            }
        } elseif ($field === 'address') {
            $orParts = [];
            foreach ($filter['values'] as $val) {
                $like = '%' . str_replace('*', '%', $val) . '%';
                $orParts[] = "(a.ADDRESS1 LIKE ? OR a.ADDRESS2 LIKE ? OR a.ADDRESS3 LIKE ? OR a.ADDRESS4 LIKE ?)";
                $bindTypes .= 'ssss';
                $bindValues[] = $like;
                $bindValues[] = $like;
                $bindValues[] = $like;
                $bindValues[] = $like;
            }
            $extraWhere .= " AND (" . implode(' OR ', $orParts) . ")";
        } else {
            $col = $allowedFilterFields[$field];
            $orParts = [];
            foreach ($filter['values'] as $val) {
                $like = str_replace('*', '%', $val);
                if (strpos($like, '%') === false) $like = '%' . $like . '%';
                $orParts[] = "$col LIKE ?";
                $bindTypes .= 's';
                $bindValues[] = $like;
            }
            $extraWhere .= " AND (" . implode(' OR ', $orParts) . ")";
        }
    }

    $fullWhere = $baseWhere . $extraWhere;

    if ($isGM) {
        $fromJoins = "
            FROM BusinessDirectoryListBusiness bdlb
            JOIN (
                SELECT g.id, g.name AS ENTITYNAME,
                       CONCAT_WS(', ', NULLIF(g.unit_suite,''), g.street_address) AS ADDRESS1,
                       g.suburb AS ADDRESS2, g.city AS ADDRESS3, '' AS ADDRESS4,
                       g.post_code AS POSTCODE, g.country AS COUNTRY, g.website AS WEBSITE
                FROM google_maps_entities g
            ) a ON a.id = bdlb.GoogleMapsId COLLATE utf8mb4_unicode_ci
        ";
    } else {
        $fromJoins = "
            FROM BusinessDirectoryListBusiness bdlb
            JOIN nzbn_registered_office_address a ON a.NZBN = CAST(bdlb.NZBN AS UNSIGNED)
            LEFT JOIN nzbn_websites w ON w.NZBN = CAST(bdlb.NZBN AS UNSIGNED)
            LEFT JOIN business_matches bm ON bm.co_nzbn = CAST(bdlb.NZBN AS UNSIGNED)
            LEFT JOIN google_maps_entities g ON g.id = bm.gm_id
        ";
    }

    // Count total
    $countSql = PageSession::sqlPrefix() . "SELECT COUNT(*) as cnt $fromJoins WHERE $fullWhere";
    $countStmt = $mysqli->prepare($countSql);
    if (!$countStmt) {
        throw new Exception("SQL prepare failed: " . $mysqli->error);
    }
    $countStmt->bind_param($bindTypes, ...$bindValues);
    if (!$countStmt->execute()) {
        throw new Exception("Count query failed: " . $countStmt->error);
    }
    $total = (int)$countStmt->get_result()->fetch_assoc()['cnt'];
    $countStmt->close();

    $totalPages = max(1, (int)ceil($total / $perPage));

    // Fetch page
    if ($isGM) {
        $selectCols = "bdlb.Id, bdlb.GoogleMapsId AS NZBN, bdlb.DirectoryId,
               a.ENTITYNAME, a.ADDRESS1, a.ADDRESS2, a.ADDRESS3, a.ADDRESS4, a.POSTCODE, a.COUNTRY,
               a.WEBSITE AS co_website,
               NULL AS gm_website,
               0 AS gm_linked";
    } else {
        $selectCols = "bdlb.Id, bdlb.NZBN, bdlb.DirectoryId,
               a.ENTITYNAME, a.ADDRESS1, a.ADDRESS2, a.ADDRESS3, a.ADDRESS4, a.POSTCODE, a.COUNTRY,
               w.WEBSITE AS co_website,
               g.website AS gm_website,
               CASE WHEN bm.id IS NOT NULL THEN 1 ELSE 0 END AS gm_linked";
    }
    $fetchSql = PageSession::sqlPrefix() . "
        SELECT $selectCols
        $fromJoins
        WHERE $fullWhere
        ORDER BY a.ENTITYNAME ASC
        LIMIT ? OFFSET ?
    ";
    $stmt = $mysqli->prepare($fetchSql);
    if (!$stmt) {
        throw new Exception("SQL prepare failed: " . $mysqli->error);
    }

    $bindTypes .= 'ii';
    $bindValues[] = $perPage;
    $bindValues[] = $offset;
    $stmt->bind_param($bindTypes, ...$bindValues);
    if (!$stmt->execute()) {
        throw new Exception("Query failed: " . $stmt->error);
    }

    $result = $stmt->get_result();
    $businesses = [];
    while ($row = $result->fetch_assoc()) {
        $addressParts = array_filter([
            $row['ADDRESS1'], $row['ADDRESS2'], $row['ADDRESS3'], $row['ADDRESS4']
        ]);

        // Determine website and source
        $website = null;
        $websiteSource = null;
        if (!empty($row['co_website'])) {
            $website = $row['co_website'];
            $websiteSource = $isGM ? 'Google Maps' : 'Companies Office';
        } elseif (!empty($row['gm_website'])) {
            $website = $row['gm_website'];
            $websiteSource = 'Google Maps';
        }

        $businesses[] = [
            'id'             => (int)$row['Id'],
            'nzbn'           => $row['NZBN'],
            'apollo_id'      => $row['DirectoryId'],
            'business_name'  => mb_convert_encoding($row['ENTITYNAME'], 'UTF-8', 'UTF-8'),
            'address'        => implode(', ', $addressParts),
            'postcode'       => $row['POSTCODE'],
            'website'        => $website,
            'website_source' => $websiteSource,
            'gm_linked'      => (bool)$row['gm_linked'],
        ];
    }
    $stmt->close();
    $mysqli->close();

    echo json_encode([
        'success'    => true,
        'total'      => $total,
        'page'       => $page,
        'per_page'   => $perPage,
        'total_pages' => $totalPages,
        'businesses' => $businesses,
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
