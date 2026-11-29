<?php
/**
 * API endpoint: POST /api/apollo/resync-people
 * Get existing people for a business (for preview before re-sync).
 * Returns people with enrichment status.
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
    $bdlbId = isset($input['bdlb_id']) ? (int)$input['bdlb_id'] : 0;

    if ($bdlbId <= 0) {
        throw new Exception("Business ID is required");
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

    $stmt = $mysqli->prepare(PageSession::sqlPrefix() . "
        SELECT p.Id, p.FirstName, p.LastName, p.Title, p.Seniority,
               p.City, p.Country, p.LinkedinUrl,
               p.EmailStatus, p.PhoneStatus,
               p.TimeEnriched, p.Email, p.DirectPhone
        FROM BusinessDirectoryListApolloPeople p
        WHERE p.BusinessDirectoryListBusinessId = ?
        ORDER BY p.FullName ASC
    ");
    if (!$stmt) {
        throw new Exception("SQL prepare failed: " . $mysqli->error);
    }

    $stmt->bind_param("i", $bdlbId);
    if (!$stmt->execute()) {
        throw new Exception("Query failed: " . $stmt->error);
    }

    $result = $stmt->get_result();
    $people = [];
    while ($row = $result->fetch_assoc()) {
        $people[] = [
            'id'          => (int)$row['Id'],
            'first_name'  => $row['FirstName'],
            'last_name'   => $row['LastName'],
            'title'       => $row['Title'],
            'seniority'   => $row['Seniority'],
            'city'        => $row['City'],
            'country'     => $row['Country'],
            'linkedin'    => $row['LinkedinUrl'],
            'enriched'    => $row['TimeEnriched'] !== null,
            'has_email'   => !empty($row['Email']),
            'has_phone'   => !empty($row['DirectPhone']),
        ];
    }
    $stmt->close();
    $mysqli->close();

    echo json_encode(['success' => true, 'people' => $people], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
