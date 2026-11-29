<?php
/**
 * API endpoint: POST /api/apollo/search-contacts
 * Searches Apollo's people database for contacts at a specific account.
 * Uses mixed_people/api_search — no enrichment, no credits consumed.
 *
 * Accepts: { apollo_account_id, person_titles[], person_locations[], page (default 1), per_page (default 25) }
 * Returns: { success, people[], total_entries, page, per_page }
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
    $apolloAccountId = isset($input['apollo_account_id']) ? trim($input['apollo_account_id']) : '';
    $personTitles    = isset($input['person_titles']) && is_array($input['person_titles']) ? $input['person_titles'] : [];
    $personLocations = isset($input['person_locations']) && is_array($input['person_locations']) ? $input['person_locations'] : [];
    $page            = isset($input['page']) ? max(1, (int)$input['page']) : 1;
    $perPage         = isset($input['per_page']) ? max(1, min(100, (int)$input['per_page'])) : 25;

    if (empty($apolloAccountId)) {
        throw new Exception("Apollo account ID is required");
    }

    // Clean up title strings
    $personTitles = array_values(array_filter(array_map('trim', $personTitles)));
    $personLocations = array_values(array_filter(array_map('trim', $personLocations)));

    $model = new ApolloSync($config);

    // Account ID != Organization ID. People search needs the organization_id.
    $searchOrgId = $apolloAccountId;
    try {
        $acc = $model->apolloRequest('GET', '/accounts/' . urlencode($apolloAccountId));
        $account = $acc['account'] ?? $acc;
        if (!empty($account['organization_id'])) {
            $searchOrgId = $account['organization_id'];
        }
    } catch (Exception $e) {
        // Fall back to account ID
    }

    // Apollo mixed_people/api_search: ALL params go as URL query params, no JSON body
    $queryParts = [];
    $queryParts[] = 'organization_ids[]=' . rawurlencode($searchOrgId);
    $queryParts[] = 'page=' . $page;
    $queryParts[] = 'per_page=' . $perPage;
    if (!empty($personTitles)) {
        foreach ($personTitles as $t) {
            $queryParts[] = 'person_titles[]=' . rawurlencode($t);
        }
    }
    if (!empty($personLocations)) {
        foreach ($personLocations as $loc) {
            $queryParts[] = 'person_locations[]=' . rawurlencode($loc);
        }
    }
    $endpoint = '/mixed_people/api_search?' . implode('&', $queryParts);

    $result = $model->apolloRequest('POST', $endpoint);
    $model->close();

    $people = [];
    if (isset($result['people']) && is_array($result['people'])) {
        foreach ($result['people'] as $person) {
            $people[] = [
                'id'               => $person['id'] ?? null,
                'first_name'       => $person['first_name'] ?? null,
                'last_name'        => $person['last_name'] ?? null,
                'name'             => $person['name'] ?? null,
                'title'            => $person['title'] ?? null,
                'headline'         => $person['headline'] ?? null,
                'linkedin_url'     => $person['linkedin_url'] ?? null,
                'city'             => $person['city'] ?? null,
                'state'            => $person['state'] ?? null,
                'country'          => $person['country'] ?? null,
                'seniority'        => $person['seniority'] ?? null,
                'departments'      => $person['departments'] ?? [],
                'email_status'     => $person['email_status'] ?? null,
                'has_email'        => $person['has_email'] ?? false,
                'has_direct_phone' => $person['has_direct_phone'] ?? false,
                'photo_url'        => $person['photo_url'] ?? null,
            ];
        }
    }

    echo json_encode([
        'success'       => true,
        'people'        => $people,
        'total_entries' => $result['total_entries'] ?? 0,
        'page'          => $page,
        'per_page'      => $perPage,
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
