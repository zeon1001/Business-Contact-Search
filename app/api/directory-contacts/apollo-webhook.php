<?php
/**
 * API endpoint: POST /api/directory-contacts/apollo-webhook
 * Receives asynchronous phone number data from Apollo after a reveal_phone_number request.
 *
 * Apollo sends:
 * {
 *   "status": "success",
 *   "people": [
 *     { "id": "apollo_person_id", "status": "success", "phone_numbers": [...] }
 *   ]
 * }
 *
 * We match people[].id back to BusinessDirectoryListApolloPeople.ApolloPersonId
 * and store the first sanitized_number as DirectPhone.
 */

header('Content-Type: application/json');

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';

    $input = json_decode(file_get_contents('php://input'), true);

    if (!is_array($input) || empty($input['people'])) {
        echo json_encode(['received' => true, 'updated' => 0]);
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

    $updated = 0;

    foreach ($input['people'] as $person) {
        $apolloId = $person['id'] ?? null;
        $status   = $person['status'] ?? '';

        if (!$apolloId || $status !== 'success') continue;

        $phoneNumbers = $person['phone_numbers'] ?? [];
        if (!is_array($phoneNumbers) || empty($phoneNumbers)) continue;

        // Get first sanitized phone number
        $phone = null;
        foreach ($phoneNumbers as $ph) {
            if (!empty($ph['sanitized_number'])) {
                $phone = $ph['sanitized_number'];
                break;
            }
        }

        if (!$phone) continue;

        // Update all contacts with this Apollo person ID
        $stmt = $mysqli->prepare("
            UPDATE BusinessDirectoryListApolloPeople
            SET DirectPhone = ?, PhoneStatus = 'verified', TimeEnriched = COALESCE(TimeEnriched, NOW())
            WHERE ApolloPersonId = ? AND (DirectPhone IS NULL OR DirectPhone = '')
        ");

        if (!$stmt) continue;

        $stmt->bind_param("ss", $phone, $apolloId);
        $stmt->execute();
        $updated += $stmt->affected_rows;
        $stmt->close();
    }

    $mysqli->close();

    echo json_encode(['received' => true, 'updated' => $updated]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['received' => false, 'error' => $e->getMessage()]);
}
