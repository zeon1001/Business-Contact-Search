<?php
/**
 * API endpoint: POST /api/apollo/resync-execute
 * Re-syncs people for a single business:
 * 1. Records which existing people were enriched (by ApolloPersonId)
 * 2. Deletes all existing people for the business
 * 3. Fetches fresh people from Apollo (with location filter)
 * 4. Inserts new people
 * 5. For people who were previously enriched, re-enriches them via Apollo
 * 6. Updates TimeLastPeopleSync
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../models/ApolloSync.php';
    require_once __DIR__ . '/../../models/PageSession.php';

    $input = json_decode(file_get_contents('php://input'), true);
    $bdlbId          = isset($input['bdlb_id']) ? (int)$input['bdlb_id'] : 0;
    $personLocations = isset($input['person_locations']) && is_array($input['person_locations']) ? $input['person_locations'] : [];

    if ($bdlbId <= 0) {
        throw new Exception("Business ID is required");
    }

    $personLocations = array_values(array_filter(array_map('trim', $personLocations)));

    $model = new ApolloSync($config);

    // Connect directly for the enrichment queries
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

    // Step 1: Get business details — determine data source from the list
    $dsStmt = $mysqli->prepare(PageSession::sqlPrefix() . "
        SELECT bdl.DataSource
        FROM BusinessDirectoryListBusiness bdlb
        JOIN BusinessDirectoryList bdl ON bdl.Id = bdlb.BusinessDirectoryListId
        WHERE bdlb.Id = ?
    ");
    if (!$dsStmt) throw new Exception("SQL prepare failed: " . $mysqli->error);
    $dsStmt->bind_param("i", $bdlbId);
    $dsStmt->execute();
    $dsRow = $dsStmt->get_result()->fetch_assoc();
    $dsStmt->close();
    $dataSource = $dsRow['DataSource'] ?? 'Companies Office';

    if ($dataSource === 'Google Maps') {
        $stmt = $mysqli->prepare(PageSession::sqlPrefix() . "
            SELECT bdlb.Id, bdlb.DirectoryId, bdlb.DirectoryGeneralOrganizationId,
                   g.name AS ENTITYNAME
            FROM BusinessDirectoryListBusiness bdlb
            JOIN google_maps_entities g ON g.id = bdlb.GoogleMapsId COLLATE utf8mb4_unicode_ci
            WHERE bdlb.Id = ?
              AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
              AND bdlb.DirectoryId IS NOT NULL AND bdlb.DirectoryId <> ''
        ");
    } else {
        $stmt = $mysqli->prepare(PageSession::sqlPrefix() . "
            SELECT bdlb.Id, bdlb.DirectoryId, bdlb.DirectoryGeneralOrganizationId,
                   a.ENTITYNAME
            FROM BusinessDirectoryListBusiness bdlb
            JOIN nzbn_registered_office_address a ON a.NZBN = CAST(bdlb.NZBN AS UNSIGNED)
            WHERE bdlb.Id = ?
              AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
              AND bdlb.DirectoryId IS NOT NULL AND bdlb.DirectoryId <> ''
        ");
    }
    if (!$stmt) throw new Exception("SQL prepare failed: " . $mysqli->error);
    $stmt->bind_param("i", $bdlbId);
    $stmt->execute();
    $biz = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$biz) {
        throw new Exception("Business not found or not synced to Apollo");
    }

    $apolloId = $biz['DirectoryId'];
    $organizationId = $biz['DirectoryGeneralOrganizationId'];
    $businessName = mb_convert_encoding($biz['ENTITYNAME'], 'UTF-8', 'UTF-8');

    // Step 2: Record previously enriched people (by ApolloPersonId)
    $enrichedStmt = $mysqli->prepare(PageSession::sqlPrefix() . "
        SELECT ApolloPersonId FROM BusinessDirectoryListApolloPeople
        WHERE BusinessDirectoryListBusinessId = ? AND TimeEnriched IS NOT NULL
    ");
    $enrichedStmt->bind_param("i", $bdlbId);
    $enrichedStmt->execute();
    $enrichedResult = $enrichedStmt->get_result();
    $previouslyEnrichedIds = [];
    while ($row = $enrichedResult->fetch_assoc()) {
        $previouslyEnrichedIds[$row['ApolloPersonId']] = true;
    }
    $enrichedStmt->close();

    // Step 3: Delete all existing people for this business
    $delStmt = $mysqli->prepare("DELETE FROM BusinessDirectoryListApolloPeople WHERE BusinessDirectoryListBusinessId = ?");
    $delStmt->bind_param("i", $bdlbId);
    $delStmt->execute();
    $deletedCount = $delStmt->affected_rows;
    $delStmt->close();

    // Step 4: Fetch organization ID if needed
    if (empty($organizationId)) {
        try {
            $acc = $model->apolloRequest('GET', '/accounts/' . urlencode($apolloId));
            $account = $acc['account'] ?? $acc;
            if (!empty($account['organization_id'])) {
                $organizationId = $account['organization_id'];
                $model->saveOrganizationId($bdlbId, $organizationId);
            }
        } catch (Exception $e) {
            // Non-fatal
        }
    }

    $searchOrgId = $organizationId ?: $apolloId;

    // Step 5: Fetch people from Apollo (same logic as people-sync-next.php)
    $allPeople = [];
    $page = 1;
    $perPage = 100;

    while (true) {
        $queryParts = [];
        $queryParts[] = 'organization_ids[]=' . rawurlencode($searchOrgId);
        $queryParts[] = 'page=' . $page;
        $queryParts[] = 'per_page=' . $perPage;
        if (!empty($personLocations)) {
            foreach ($personLocations as $loc) {
                $queryParts[] = 'person_locations[]=' . rawurlencode($loc);
            }
        }
        $endpoint = '/mixed_people/api_search?' . implode('&', $queryParts);

        $result = $model->apolloRequest('POST', $endpoint);

        $people = $result['people'] ?? [];
        if (empty($people)) break;

        $allPeople = array_merge($allPeople, $people);

        $totalEntries = $result['total_entries'] ?? 0;
        if (count($allPeople) >= $totalEntries || count($people) < $perPage) break;

        $page++;
        if ($page > 10) break;
    }

    // Step 6: Insert fresh people
    $insertedCount = $model->insertApolloPeople($bdlbId, $allPeople);

    // Step 7: Re-enrich previously enriched people
    $reEnrichedCount = 0;
    $webhookUrl = $config['apollo']['webhook_url'] ?? '';

    // Build a map of new person IDs
    $newPersonMap = [];
    foreach ($allPeople as $person) {
        $pid = $person['id'] ?? null;
        if ($pid) $newPersonMap[$pid] = true;
    }

    // Find which previously enriched people are still in the new set
    $toReEnrich = [];
    foreach ($previouslyEnrichedIds as $apolloPersonId => $v) {
        if (isset($newPersonMap[$apolloPersonId])) {
            $toReEnrich[] = $apolloPersonId;
        }
    }

    if (!empty($toReEnrich)) {
        // Get their new DB IDs
        $placeholders = implode(',', array_fill(0, count($toReEnrich), '?'));
        $types = str_repeat('s', count($toReEnrich));
        $lookupStmt = $mysqli->prepare(PageSession::sqlPrefix() . "
            SELECT Id, ApolloPersonId FROM BusinessDirectoryListApolloPeople
            WHERE BusinessDirectoryListBusinessId = ? AND ApolloPersonId IN ($placeholders)
        ");
        $lookupParams = array_merge([$bdlbId], $toReEnrich);
        $lookupStmt->bind_param('i' . $types, ...$lookupParams);
        $lookupStmt->execute();
        $lookupResult = $lookupStmt->get_result();

        $enrichTargets = [];
        while ($row = $lookupResult->fetch_assoc()) {
            $enrichTargets[] = [
                'db_id' => (int)$row['Id'],
                'apollo_person_id' => $row['ApolloPersonId'],
            ];
        }
        $lookupStmt->close();

        // Enrich each person via Apollo match API
        require_once __DIR__ . '/../../models/DirectoryContacts.php';
        $dcModel = new DirectoryContacts($config);

        foreach ($enrichTargets as $target) {
            try {
                $payload = [
                    'id'                     => $target['apollo_person_id'],
                    'reveal_personal_emails' => true,
                    'reveal_phone_number'    => true,
                ];
                if (!empty($webhookUrl)) {
                    $payload['webhook_url'] = $webhookUrl;
                }

                $response = $model->apolloRequest('POST', '/people/match', $payload, 30);
                $person = $response['person'] ?? $response;

                $email = $person['email'] ?? null;
                $phone = null;
                if (!empty($person['phone_numbers']) && is_array($person['phone_numbers'])) {
                    foreach ($person['phone_numbers'] as $ph) {
                        if (!empty($ph['sanitized_number'])) {
                            $phone = $ph['sanitized_number'];
                            break;
                        }
                    }
                }

                $emailStatus = $person['email_status'] ?? null;
                $phoneStatus = $person['phone_status'] ?? null;
                $rawJson = json_encode($person);

                $dcModel->updateEnrichedContact(
                    $target['db_id'], $email, $phone, $emailStatus, $phoneStatus, $rawJson,
                    $person['last_name'] ?? null, $person['city'] ?? null, $person['country'] ?? null
                );

                $reEnrichedCount++;
            } catch (Exception $e) {
                // Non-fatal per person — continue with others
            }
        }

        $dcModel->close();
    }

    // Step 8: Update TimeLastPeopleSync
    $model->markPeopleSynced($bdlbId);

    $model->close();
    $mysqli->close();

    echo json_encode([
        'success'           => true,
        'business_name'     => $businessName,
        'deleted_count'     => $deletedCount,
        'people_found'      => count($allPeople),
        'people_inserted'   => $insertedCount,
        're_enriched_count' => $reEnrichedCount,
        'previously_enriched_count' => count($previouslyEnrichedIds),
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
