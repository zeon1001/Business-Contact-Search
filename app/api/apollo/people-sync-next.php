<?php
/**
 * API endpoint: POST /api/apollo/people-sync-next
 * Processes ONE business: searches Apollo for people at that organization,
 * inserts them into BusinessDirectoryListApolloPeople, marks the business as synced.
 *
 * Accepts: { list_id, person_locations[] }
 * Returns: { success, complete, business_name, business_address, logo_url,
 *            industry, short_description, people_found, people_inserted, remaining_count }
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

    $input = json_decode(file_get_contents('php://input'), true);
    $listId          = isset($input['list_id']) ? (int)$input['list_id'] : 0;
    $personLocations = isset($input['person_locations']) && is_array($input['person_locations']) ? $input['person_locations'] : [];

    if ($listId <= 0) {
        throw new Exception("List ID is required");
    }

    $personLocations = array_values(array_filter(array_map('trim', $personLocations)));

    $model = new ApolloSync($config);

    // Get next business pending people sync
    $biz = $model->getNextBusinessForPeopleSync($listId);

    if (!$biz) {
        $model->close();
        echo json_encode(['success' => true, 'complete' => true]);
        exit();
    }

    $apolloId = $biz['directory_id'];
    $bdlbId = $biz['id'];
    $storedOrgId = $biz['organization_id'] ?? null;

    // Fetch account details for logo/description
    $logoUrl = null;
    $industry = null;
    $shortDescription = null;
    $organizationId = $storedOrgId;
    try {
        $acc = $model->apolloRequest('GET', '/accounts/' . urlencode($apolloId));
        $account = $acc['account'] ?? $acc;
        $logoUrl = $account['logo_url'] ?? null;
        $industry = $account['industry'] ?? null;
        $shortDescription = $account['short_description'] ?? null;
        // If we don't have the organization_id stored, extract from API and save it
        if (empty($organizationId) && !empty($account['organization_id'])) {
            $organizationId = $account['organization_id'];
            $model->saveOrganizationId($bdlbId, $organizationId);
        }
    } catch (Exception $e) {
        // Non-fatal — continue without account details
    }

    // organization_ids[] requires Apollo's internal organization ID, not our account ID
    $searchOrgId = $organizationId ?: $apolloId;

    // Search for people at this organization, paginate through all results
    $allPeople = [];
    $page = 1;
    $perPage = 100;

    while (true) {
        // Apollo mixed_people/api_search: ALL params go as URL query params, no JSON body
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
        if (count($allPeople) >= $totalEntries || count($people) < $perPage) {
            break;
        }

        $page++;

        // Safety: cap at 10 pages (1000 people per business)
        if ($page > 10) break;
    }

    // Insert people into DB
    $insertedCount = $model->insertApolloPeople($bdlbId, $allPeople);

    // Mark this business as people-synced
    $model->markPeopleSynced($bdlbId);

    // Get remaining count
    $status = $model->getPeopleSyncStatus($listId);

    $model->close();

    echo json_encode([
        'success'           => true,
        'complete'          => false,
        'business_name'     => $biz['business_name'],
        'business_address'  => $biz['address'],
        'logo_url'          => $logoUrl,
        'industry'          => $industry,
        'short_description' => $shortDescription,
        'people_found'      => count($allPeople),
        'people_inserted'   => $insertedCount,
        'remaining_count'   => $status['pending_count'],
        'account_id'        => $apolloId,
        'organization_id'   => $organizationId,
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
