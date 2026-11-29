<?php
/**
 * API endpoint: POST /api/directory-contacts/enrich-batch
 * Enriches a batch of contacts via Apollo people/bulk_match.
 * Falls back to individual people/match calls if bulk fails.
 *
 * Body: { ids: [int, ...max 10], reveal_email: bool, reveal_phone: bool }
 * Returns: { success, results: [{ id, name, email, phone, status }] }
 */

header('Content-Type: application/json');

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../models/DirectoryContacts.php';
    require_once __DIR__ . '/../../models/ApolloSync.php';

    $input = json_decode(file_get_contents('php://input'), true);

    $ids         = $input['ids'] ?? [];
    $revealEmail = !empty($input['reveal_email']);
    $revealPhone = !empty($input['reveal_phone']);

    if (empty($ids) || !is_array($ids)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'ids array is required']);
        exit();
    }

    if (!$revealEmail && !$revealPhone) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'At least one of reveal_email or reveal_phone must be true']);
        exit();
    }

    // Cap at 10 per batch
    $ids = array_slice(array_map('intval', $ids), 0, 10);

    $dcModel    = new DirectoryContacts($config);
    $apolloModel = new ApolloSync($config);

    // Fetch contacts from DB
    $contacts = $dcModel->getContactsForEnrichment($ids);

    if (empty($contacts)) {
        $dcModel->close();
        $apolloModel->close();
        echo json_encode(['success' => true, 'results' => []]);
        exit();
    }

    // Build Apollo bulk match request
    $details = [];
    $contactMap = []; // apollo_person_id => contact row
    foreach ($contacts as $c) {
        if (empty($c['apollo_person_id'])) continue;
        $details[] = ['id' => $c['apollo_person_id']];
        $contactMap[$c['apollo_person_id']] = $c;
    }

    $results = [];

    // Webhook URL needed for phone reveals
    $webhookUrl = $config['apollo']['webhook_url'] ?? '';

    if (!empty($details)) {
        $bulkSuccess = false;

        // Try bulk match first
        try {
            $bulkPayload = [
                'reveal_personal_emails' => $revealEmail,
                'reveal_phone_number'    => $revealPhone,
                'details'                => $details,
            ];
            if ($revealPhone && !empty($webhookUrl)) {
                $bulkPayload['webhook_url'] = $webhookUrl;
            }

            $response = $apolloModel->apolloRequest('POST', '/people/bulk_match', $bulkPayload, 60);

            // Apollo may return matches or people array
            $matches = $response['matches'] ?? ($response['people'] ?? []);

            if (is_array($matches) && count($matches) > 0) {
                $bulkSuccess = true;
                foreach ($matches as $person) {
                    if (!$person) continue;
                    $apolloId = $person['id'] ?? null;
                    $contact = $apolloId ? ($contactMap[$apolloId] ?? null) : null;

                    $email = $person['email'] ?? null;
                    $phone = null;
                    if (!empty($person['phone_numbers']) && is_array($person['phone_numbers'])) {
                        // Get first direct dial phone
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

                    $name = trim(($person['first_name'] ?? '') . ' ' . ($person['last_name'] ?? ''));

                    if ($contact) {
                        $dcModel->updateEnrichedContact(
                            $contact['id'], $email, $phone, $emailStatus, $phoneStatus, $rawJson,
                            $person['last_name'] ?? null, $person['city'] ?? null, $person['country'] ?? null
                        );

                        $results[] = [
                            'id'     => $contact['id'],
                            'name'   => $name ?: ($contact['first_name'] . ' ' . $contact['last_name']),
                            'email'  => $email,
                            'phone'  => $phone,
                            'status' => 'success',
                        ];

                        // Remove from map so we know which ones didn't match
                        unset($contactMap[$apolloId]);
                    }
                }

                // Any remaining contacts in map didn't match in bulk
                foreach ($contactMap as $apolloId => $c) {
                    $results[] = [
                        'id'     => $c['id'],
                        'name'   => $c['first_name'] . ' ' . $c['last_name'],
                        'email'  => null,
                        'phone'  => null,
                        'status' => 'no_match',
                    ];
                }
            }
        } catch (Exception $e) {
            // Bulk failed, fall through to individual
        }

        // Fallback: individual enrichment for any that didn't succeed via bulk
        if (!$bulkSuccess) {
            foreach ($contacts as $c) {
                if (empty($c['apollo_person_id'])) {
                    $results[] = [
                        'id'     => $c['id'],
                        'name'   => $c['first_name'] . ' ' . $c['last_name'],
                        'email'  => null,
                        'phone'  => null,
                        'status' => 'error',
                        'error'  => 'No Apollo person ID',
                    ];
                    continue;
                }

                try {
                    $payload = [
                        'id'                     => $c['apollo_person_id'],
                        'reveal_personal_emails' => $revealEmail,
                        'reveal_phone_number'    => $revealPhone,
                    ];
                    if ($revealPhone && !empty($webhookUrl)) {
                        $payload['webhook_url'] = $webhookUrl;
                    }

                    $response = $apolloModel->apolloRequest('POST', '/people/match', $payload, 30);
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
                        $c['id'], $email, $phone, $emailStatus, $phoneStatus, $rawJson,
                        $person['last_name'] ?? null, $person['city'] ?? null, $person['country'] ?? null
                    );

                    $name = trim(($person['first_name'] ?? '') . ' ' . ($person['last_name'] ?? ''));

                    $results[] = [
                        'id'     => $c['id'],
                        'name'   => $name ?: ($c['first_name'] . ' ' . $c['last_name']),
                        'email'  => $email,
                        'phone'  => $phone,
                        'status' => 'success',
                    ];
                } catch (Exception $e) {
                    $results[] = [
                        'id'     => $c['id'],
                        'name'   => $c['first_name'] . ' ' . $c['last_name'],
                        'email'  => null,
                        'phone'  => null,
                        'status' => 'error',
                        'error'  => $e->getMessage(),
                    ];
                }
            }
        }
    }

    $dcModel->close();
    $apolloModel->close();

    echo json_encode([
        'success' => true,
        'results' => $results,
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
