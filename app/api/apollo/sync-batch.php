<?php
/**
 * API endpoint: POST /api/apollo/sync-batch
 * Syncs a batch of businesses to Apollo.io using bulk API endpoints.
 * Much faster than sync-next which processes one at a time.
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
    $batchSize      = isset($input['batch_size']) ? (int)$input['batch_size'] : 25;
    $apolloListName = isset($input['apollo_list_name']) ? trim($input['apollo_list_name']) : '';

    if ($listId <= 0) {
        throw new Exception("List ID is required");
    }

    $batchSize = max(1, min(100, $batchSize));

    $model = new ApolloSync($config);

    // Fetch batch of businesses
    $batch = $model->getNextBatchToSync($listId, $isUpdate, $batchSize);

    if ($batch['complete']) {
        $model->close();
        echo json_encode(['success' => true, 'complete' => true]);
        exit();
    }

    $businesses = $batch['businesses'];
    $synced = [];
    $failed = [];

    if ($isUpdate) {
        // --- Bulk update: process each account individually via PUT ---
        // Apollo's bulk_update endpoint applies the same changes to all accounts,
        // but we need different data per account, so we use individual PUT calls.
        foreach ($businesses as $biz) {
            try {
                $accountData = buildAccountData($biz, $apolloListName);
                $resp = $model->apolloRequest('PUT', '/accounts/' . $biz['directory_id'], $accountData);
                // Extract and save organization_id from update response
                $account = $resp['account'] ?? $resp;
                $orgId = $account['organization_id'] ?? null;
                if ($orgId) {
                    $model->saveOrganizationId($biz['id'], $orgId);
                }
                $synced[] = [
                    'business_name' => $biz['business_name'],
                    'apollo_id'     => $biz['directory_id'],
                    'nzbn'          => $biz['nzbn'],
                ];
            } catch (Exception $e) {
                $failed[] = [
                    'business_name' => $biz['business_name'],
                    'error'         => $e->getMessage(),
                ];
            }
        }
    } else {
        // --- Bulk create: use POST /accounts/bulk_create ---
        $accountsPayload = [];
        $bulkError = '';

        foreach ($businesses as $biz) {
            // No label_names here — bulk_create doesn't support it; labels applied via PATCH after
            $accountsPayload[] = buildAccountData($biz, '');
        }

        $unmatched = $businesses; // start with all; remove as matched

        try {
            $result = $model->apolloRequest('POST', '/accounts/bulk_create', [
                'accounts' => $accountsPayload,
            ], 60);

            // Collect all returned accounts (new + existing/deduped)
            $returnedAccounts = [];
            if (isset($result['accounts']) && is_array($result['accounts'])) {
                foreach ($result['accounts'] as $acc) {
                    $returnedAccounts[] = $acc;
                }
            }
            if (isset($result['existing_accounts']) && is_array($result['existing_accounts'])) {
                foreach ($result['existing_accounts'] as $acc) {
                    $returnedAccounts[] = $acc;
                }
            }

            // Build lookups by normalized name and domain
            $accountsByName = [];
            $accountsByDomain = [];
            $orgIdByAccId = [];
            foreach ($returnedAccounts as $acc) {
                $accId = $acc['id'] ?? '';
                if (empty($accId)) continue;

                $orgId = $acc['organization_id'] ?? null;
                if ($orgId) {
                    $orgIdByAccId[$accId] = $orgId;
                }

                $name = strtolower(trim($acc['name'] ?? ''));
                if (!empty($name)) {
                    $accountsByName[$name] = $accId;
                    $accountsByName[sanitizeName($name)] = $accId;
                }

                $domain = strtolower(trim($acc['domain'] ?? ''));
                if (!empty($domain)) {
                    $accountsByDomain[$domain] = $accId;
                }
            }

            // Match returned accounts to local businesses
            $mappings = [];
            $matchedApolloIds = [];
            $stillUnmatched = [];
            foreach ($unmatched as $biz) {
                $apolloId = null;

                // Try exact name match
                $normalizedName = strtolower(trim($biz['business_name']));
                if (isset($accountsByName[$normalizedName])) {
                    $apolloId = $accountsByName[$normalizedName];
                }

                // Try sanitized name match
                if (!$apolloId) {
                    $sanitized = sanitizeName($normalizedName);
                    if (isset($accountsByName[$sanitized])) {
                        $apolloId = $accountsByName[$sanitized];
                    }
                }

                // Try domain match from website
                if (!$apolloId && !empty($biz['website'])) {
                    $domain = strtolower(trim(parse_url($biz['website'], PHP_URL_HOST) ?: $biz['website']));
                    $domain = preg_replace('/^www\./', '', $domain);
                    if (isset($accountsByDomain[$domain])) {
                        $apolloId = $accountsByDomain[$domain];
                    }
                }

                if ($apolloId) {
                    $mappings[] = ['row_id' => $biz['id'], 'account_id' => $apolloId, 'organization_id' => $orgIdByAccId[$apolloId] ?? null];
                    $matchedApolloIds[] = $apolloId;
                    $synced[] = [
                        'business_name' => $biz['business_name'],
                        'apollo_id'     => $apolloId,
                        'nzbn'          => $biz['nzbn'],
                    ];
                } else {
                    $stillUnmatched[] = $biz;
                }
            }

            if (!empty($mappings)) {
                $model->saveApolloAccountIds($mappings);
            }

            // Apply label to matched accounts (bulk_create does not assign labels)
            if (!empty($apolloListName) && !empty($matchedApolloIds)) {
                foreach ($matchedApolloIds as $aid) {
                    try {
                        $model->addLabelToAccount($aid, $apolloListName);
                    } catch (Exception $e) {
                        // Label failed but account was created — not fatal
                    }
                }
            }

            $unmatched = $stillUnmatched;

        } catch (Exception $e) {
            // Bulk call failed — all businesses go to individual fallback
            $bulkError = $e->getMessage();
        }

        // Fallback: create unmatched businesses individually
        foreach ($unmatched as $biz) {
            try {
                // Individual POST /accounts — create without label
                $accountData = buildAccountData($biz, '');
                $resp = $model->apolloRequest('POST', '/accounts', $accountData, 30);
                $account = $resp['account'] ?? $resp;
                $apolloId = $account['id'] ?? '';
                $orgId = $account['organization_id'] ?? null;
                if (!empty($apolloId)) {
                    $model->saveApolloAccountId($biz['id'], $apolloId, $orgId);
                    // Apply label via PATCH (reliable method)
                    if (!empty($apolloListName)) {
                        try {
                            $model->addLabelToAccount($apolloId, $apolloListName);
                        } catch (Exception $e) {
                            // Label failed but account was created — not fatal
                        }
                    }
                    $synced[] = [
                        'business_name' => $biz['business_name'],
                        'apollo_id'     => $apolloId,
                        'nzbn'          => $biz['nzbn'],
                    ];
                } else {
                    $failed[] = [
                        'business_name' => $biz['business_name'],
                        'error'         => 'No account ID in Apollo response',
                    ];
                }
            } catch (Exception $e) {
                $failed[] = [
                    'business_name' => $biz['business_name'],
                    'error'         => $e->getMessage(),
                ];
            }
        }
    }

    // Save ApolloListId on the directory list if not already set
    if (!empty($apolloListName) && $listId > 0 && !empty($synced)) {
        try {
            $mysqli2 = new mysqli(
                $config['database']['host'],
                $config['database']['user'],
                $config['database']['pass'],
                $config['database']['db'],
                $config['database']['port']
            );
            if (!$mysqli2->connect_errno) {
                $upd = $mysqli2->prepare("UPDATE BusinessDirectoryList SET ApolloListId = ? WHERE Id = ? AND (ApolloListId IS NULL OR ApolloListId = '')");
                if ($upd) {
                    $upd->bind_param("si", $apolloListName, $listId);
                    $upd->execute();
                    $upd->close();
                }
                $mysqli2->close();
            }
        } catch (Exception $e) {
            // Non-fatal
        }
    }

    $model->close();

    $response = [
        'success'     => true,
        'complete'    => false,
        'batch_count' => count($businesses),
        'synced'      => $synced,
        'failed'      => $failed,
        'is_update'   => $isUpdate,
    ];
    if (!empty($bulkError)) {
        $response['bulk_error'] = $bulkError;
    }
    echo json_encode($response, JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}

/**
 * Build Apollo account data payload from a business row.
 */
function buildAccountData($biz, $apolloListName) {
    $addressParts = array_filter([
        $biz['address1'],
        $biz['address2'],
        $biz['address3'],
        $biz['address4'],
    ]);
    $address = implode(', ', $addressParts);

    $data = ['name' => $biz['business_name']];

    if (!empty($biz['website'])) {
        $data['website_url'] = $biz['website'];
    }
    if (!empty($address)) {
        $data['raw_address'] = $address;
    }
    if (!empty($biz['postcode'])) {
        $data['postal_code'] = $biz['postcode'];
    }
    if (!empty($biz['country'])) {
        $data['country'] = $biz['country'];
    }
    if (!empty($apolloListName)) {
        $data['label_names'] = [$apolloListName];
    }

    return $data;
}

/**
 * Sanitize a company name for fuzzy matching.
 * Strips common NZ/international suffixes and extra whitespace.
 */
function sanitizeName($name) {
    $name = strtolower(trim($name));
    $name = preg_replace('/\b(limited|ltd|incorporated|inc|pty|nz|new zealand|company|co)\b\.?/', '', $name);
    $name = preg_replace('/[^a-z0-9]+/', ' ', $name);
    return trim($name);
}
