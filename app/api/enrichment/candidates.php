<?php
/**
 * API endpoint: GET /api/enrichment/candidates
 * Returns the count (or batch) of un-geocoded businesses matching optional filters.
 *
 * Query params (all optional):
 *   mode      - 'count' (default) or 'batch' (returns up to 1000 rows)
 *   postcodes - Comma-separated list of postcodes
 *   suburb    - Substring match against ADDRESS2
 *   city      - Substring match against ADDRESS3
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

    $mode      = isset($_GET['mode']) ? trim($_GET['mode']) : 'count';
    $postcodes = isset($_GET['postcodes']) ? trim($_GET['postcodes']) : '';
    $suburb    = isset($_GET['suburb'])    ? trim($_GET['suburb'])    : '';
    $city      = isset($_GET['city'])      ? trim($_GET['city'])      : '';

    // Base condition: only businesses never attempted (geocode NULL and not marked as failed)
    $where = ["geocode IS NULL AND geocode_failed = 0"];
    $params = [];
    $types = '';

    // Build OR conditions for filters
    $filterConditions = [];

    if (!empty($postcodes)) {
        $codes = array_map('trim', explode(',', $postcodes));
        $codes = array_filter($codes);
        if (count($codes) > 0) {
            $placeholders = implode(',', array_fill(0, count($codes), '?'));
            $filterConditions[] = "POSTCODE IN ($placeholders)";
            foreach ($codes as $code) {
                $params[] = $code;
                $types .= 's';
            }
        }
    }

    if (!empty($suburb)) {
        $filterConditions[] = "ADDRESS2 LIKE ?";
        $params[] = '%' . $suburb . '%';
        $types .= 's';
    }

    if (!empty($city)) {
        $filterConditions[] = "ADDRESS3 LIKE ?";
        $params[] = '%' . $city . '%';
        $types .= 's';
    }

    if (count($filterConditions) > 0) {
        $where[] = '(' . implode(' OR ', $filterConditions) . ')';
    }

    $whereClause = implode(' AND ', $where);

    if ($mode === 'batch') {
        $sql = "SELECT NZBN, ENTITYNAME, ADDRESS1, ADDRESS2, ADDRESS3, ADDRESS4, POSTCODE, COUNTRY
                FROM nzbn_registered_office_address
                WHERE $whereClause
                LIMIT 1000";
    } else {
        $sql = "SELECT COUNT(*) as candidate_count
                FROM nzbn_registered_office_address
                WHERE $whereClause";
    }

    $stmt = $mysqli->prepare(PageSession::sqlPrefix() . $sql);
    if (!$stmt) {
        throw new Exception("SQL prepare failed: " . $mysqli->error);
    }

    if (!empty($types)) {
        $stmt->bind_param($types, ...$params);
    }

    if (!$stmt->execute()) {
        throw new Exception("Query failed: " . $stmt->error);
    }

    $result = $stmt->get_result();

    if ($mode === 'batch') {
        $candidates = [];
        while ($row = $result->fetch_assoc()) {
            $candidates[] = [
                'nzbn'       => $row['NZBN'],
                'entityname' => $row['ENTITYNAME'],
                'address1'   => $row['ADDRESS1'],
                'address2'   => $row['ADDRESS2'],
                'address3'   => $row['ADDRESS3'],
                'address4'   => $row['ADDRESS4'],
                'postcode'   => $row['POSTCODE'],
                'country'    => $row['COUNTRY'],
            ];
        }
        $stmt->close();
        $mysqli->close();
        echo json_encode(['success' => true, 'candidates' => $candidates], JSON_UNESCAPED_UNICODE);
    } else {
        $count = (int)$result->fetch_assoc()['candidate_count'];
        $stmt->close();
        $mysqli->close();
        echo json_encode(['success' => true, 'candidate_count' => $count], JSON_UNESCAPED_UNICODE);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
