<?php
/**
 * API endpoint: POST /api/directory-contacts/sync-next
 * Syncs contacts from Apollo for the next unsynced business in a directory list.
 * Uses ApolloSync methods: getNextBusinessForPeopleSync, insertApolloPeople, markPeopleSynced.
 *
 * Body: { list_id: int }
 * Returns: { success, complete, business_name, nzbn, inserted, total_fetched }
 *      or: { success, complete: true } when all businesses are synced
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

    $input  = json_decode(file_get_contents('php://input'), true);
    $listId = isset($input['list_id']) ? (int)$input['list_id'] : 0;

    if ($listId <= 0) {
        throw new Exception("list_id is required");
    }

    $apollo = new ApolloSync($config);
    $next   = $apollo->getNextBusinessForPeopleSync($listId);

    if (!$next) {
        $apollo->close();
        echo json_encode(['success' => true, 'complete' => true]);
        exit();
    }

    // Resolve organization ID for people search
    $orgId = $next['organization_id'];
    if (empty($orgId)) {
        // Look up org ID from Apollo account
        try {
            $acc = $apollo->apolloRequest('GET', '/accounts/' . urlencode($next['directory_id']));
            $account = $acc['account'] ?? $acc;
            $orgId = $account['organization_id'] ?? $next['directory_id'];
        } catch (Exception $e) {
            $orgId = $next['directory_id'];
        }
    }

    // Fetch all people from Apollo using query-params approach
    $allPeople    = [];
    $page         = 1;
    $perPage      = 100;
    $totalEntries = 0;

    do {
        $queryParts = [];
        $queryParts[] = 'organization_ids[]=' . rawurlencode($orgId);
        $queryParts[] = 'page=' . $page;
        $queryParts[] = 'per_page=' . $perPage;
        $endpoint = '/mixed_people/api_search?' . implode('&', $queryParts);

        $result = $apollo->apolloRequest('POST', $endpoint);

        $people = isset($result['people']) && is_array($result['people']) ? $result['people'] : [];
        $totalEntries = isset($result['pagination']['total_entries'])
            ? (int)$result['pagination']['total_entries']
            : (isset($result['total_entries']) ? (int)$result['total_entries'] : 0);

        $allPeople = array_merge($allPeople, $people);
        $page++;
    } while (count($allPeople) < $totalEntries && !empty($people));

    // Upsert into BusinessDirectoryListApolloPeople
    $inserted = $apollo->insertApolloPeople($next['id'], $allPeople);

    // Mark business as people-synced
    $apollo->markPeopleSynced($next['id']);
    $apollo->close();

    echo json_encode([
        'success'       => true,
        'complete'      => false,
        'business_name' => $next['business_name'],
        'nzbn'          => $next['nzbn'],
        'inserted'      => $inserted,
        'total_fetched' => count($allPeople),
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
