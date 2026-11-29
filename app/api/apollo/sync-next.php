<?php
/**
 * API endpoint: POST /api/apollo/sync-next
 * Syncs the next business to Apollo.io as an account.
 * Creates or updates the account.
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
    $listId         = isset($input['list_id']) ? (int)$input['list_id'] : 0;
    $isUpdate       = !empty($input['is_update']);
    $apolloListName = isset($input['apollo_list_name']) ? trim($input['apollo_list_name']) : '';

    if ($listId <= 0) {
        throw new Exception("List ID is required");
    }

    $model = new ApolloSync($config);

    // Get next business to sync
    $business = $model->getNextBusinessToSync($listId, $isUpdate);

    if ($business['complete']) {
        $model->close();
        echo json_encode(['success' => true, 'complete' => true]);
        exit();
    }

    // Build address string
    $addressParts = array_filter([
        $business['address1'],
        $business['address2'],
        $business['address3'],
        $business['address4'],
    ]);
    $address = implode(', ', $addressParts);

    // Build Apollo account data
    $accountData = [
        'name' => $business['business_name'],
    ];

    if (!empty($business['website'])) {
        $accountData['website_url'] = $business['website'];
    }

    if (!empty($address)) {
        $accountData['raw_address'] = $address;
    }

    if (!empty($business['postcode'])) {
        $accountData['postal_code'] = $business['postcode'];
    }

    if (!empty($business['country'])) {
        $accountData['country'] = $business['country'];
    }

    // Apply Apollo list label to the account
    if (!empty($apolloListName)) {
        $accountData['label_names'] = [$apolloListName];
    }

    // If updating an existing account, use the update endpoint
    if ($isUpdate && !empty($business['directory_id'])) {
        $result = $model->apolloRequest('PUT', '/accounts/' . $business['directory_id'], $accountData);
        $accountId = $business['directory_id'];
        // Extract and save organization_id from update response
        $account = $result['account'] ?? $result;
        $orgId = $account['organization_id'] ?? null;
        if ($orgId) {
            $model->saveOrganizationId($business['id'], $orgId);
        }
    } else {
        // Create new account on Apollo
        $result = $model->apolloRequest('POST', '/accounts', $accountData);
        $account = $result['account'] ?? $result;
        $accountId = $account['id'] ?? null;
        $orgId = $account['organization_id'] ?? null;

        if (empty($accountId)) {
            throw new Exception("Apollo did not return an account ID for " . $business['business_name']);
        }

        // Save Apollo account ID and organization ID locally
        $model->saveApolloAccountId($business['id'], $accountId, $orgId);
    }

    $model->close();

    echo json_encode([
        'success'        => true,
        'complete'       => false,
        'nzbn'           => $business['nzbn'],
        'business_name'  => $business['business_name'],
        'apollo_id'      => $accountId,
        'is_update'      => $isUpdate,
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
