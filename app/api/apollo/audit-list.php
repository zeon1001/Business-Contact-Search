<?php
/**
 * API endpoint: POST /api/apollo/audit-list
 * Checks which synced accounts in a directory list are assigned to a given Apollo label.
 * Fetches each account from Apollo in a batch and checks label_ids.
 *
 * Accepts: { list_id, apollo_list_name, offset (default 0), batch_size (default 10) }
 * Returns: { success, total_synced, checked, in_list, not_in_list, missing[], complete }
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
    $apolloListName = isset($input['apollo_list_name']) ? trim($input['apollo_list_name']) : '';
    $offset         = isset($input['offset']) ? (int)$input['offset'] : 0;
    $batchSize      = isset($input['batch_size']) ? (int)$input['batch_size'] : 10;

    if ($listId <= 0) {
        throw new Exception("List ID is required");
    }
    if (empty($apolloListName)) {
        throw new Exception("Apollo list name is required");
    }

    $batchSize = max(1, min(25, $batchSize));

    $model = new ApolloSync($config);

    // Get all synced accounts from our DB
    $allAccounts = $model->getSyncedAccounts($listId);
    $totalSynced = count($allAccounts);

    // Find the Apollo label ID for this name
    $labelId = $model->getLabelIdByName($apolloListName);

    // Slice the batch
    $batch = array_slice($allAccounts, $offset, $batchSize);
    $inList = 0;
    $notInList = 0;
    $missing = [];

    foreach ($batch as $acct) {
        $check = $model->checkAccountLabel($acct['apollo_id'], $labelId ?: '__nonexistent__');

        // Opportunistically save organization_id from the account response
        if (isset($check['account']['organization_id']) && !empty($check['account']['organization_id'])) {
            try {
                $model->saveOrganizationId($acct['id'], $check['account']['organization_id']);
            } catch (Exception $e) {
                // Non-fatal
            }
        }

        if ($check['has_label']) {
            $inList++;
        } else {
            $notInList++;
            $missing[] = [
                'apollo_id'     => $acct['apollo_id'],
                'business_name' => $acct['business_name'],
                'nzbn'          => $acct['nzbn'],
                'row_id'        => $acct['id'],
                'error'         => $check['error'] ?? null,
            ];
        }
    }

    $checked = $offset + count($batch);
    $complete = $checked >= $totalSynced;

    $model->close();

    echo json_encode([
        'success'      => true,
        'total_synced' => $totalSynced,
        'checked'      => $checked,
        'in_list'      => $inList,
        'not_in_list'  => $notInList,
        'missing'      => $missing,
        'complete'     => $complete,
        'label_exists' => $labelId !== null,
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
