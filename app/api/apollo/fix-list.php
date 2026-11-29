<?php
/**
 * API endpoint: POST /api/apollo/fix-list
 * Adds the selected Apollo label to a batch of accounts that are missing it.
 * Uses PATCH /accounts/{id} with label_names.
 *
 * Accepts: { accounts: [{apollo_id, business_name}], apollo_list_name }
 * Returns: { success, fixed[], failed[] }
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
    $accounts       = isset($input['accounts']) && is_array($input['accounts']) ? $input['accounts'] : [];
    $apolloListName = isset($input['apollo_list_name']) ? trim($input['apollo_list_name']) : '';

    if (empty($accounts)) {
        throw new Exception("No accounts provided");
    }
    if (empty($apolloListName)) {
        throw new Exception("Apollo list name is required");
    }

    $model = new ApolloSync($config);

    $fixed = [];
    $failed = [];

    foreach ($accounts as $acct) {
        $apolloId = $acct['apollo_id'] ?? '';
        $bizName  = $acct['business_name'] ?? '';
        $rowId    = isset($acct['row_id']) ? (int)$acct['row_id'] : 0;

        if (empty($apolloId)) {
            $failed[] = ['business_name' => $bizName, 'error' => 'Missing Apollo ID'];
            continue;
        }

        try {
            $resp = $model->addLabelToAccount($apolloId, $apolloListName);
            // Save organization_id from the PATCH response
            $account = $resp['account'] ?? $resp;
            if ($rowId > 0 && !empty($account['organization_id'])) {
                try {
                    $model->saveOrganizationId($rowId, $account['organization_id']);
                } catch (Exception $e) {
                    // Non-fatal
                }
            }
            $fixed[] = ['apollo_id' => $apolloId, 'business_name' => $bizName];
        } catch (Exception $e) {
            $failed[] = ['apollo_id' => $apolloId, 'business_name' => $bizName, 'error' => $e->getMessage()];
        }
    }

    $model->close();

    echo json_encode([
        'success' => true,
        'fixed'   => $fixed,
        'failed'  => $failed,
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
