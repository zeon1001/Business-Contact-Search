<?php

require_once __DIR__ . '/PageSession.php';

class ApolloSync {
    private $mysqli;
    private $config;

    public function __construct($config) {
        $this->config = $config;
        $this->mysqli = new mysqli(
            $config['database']['host'],
            $config['database']['user'],
            $config['database']['pass'],
            $config['database']['db'],
            $config['database']['port']
        );

        if ($this->mysqli->connect_errno) {
            throw new Exception("Database connection failed: " . $this->mysqli->connect_error);
        }
    }

    /** Prefix a SQL string with the page session tracking comment. */
    private function tagSql($sql) {
        return PageSession::sqlPrefix() . $sql;
    }

    /**
     * Get the DataSource for a directory list.
     * Returns 'Companies Office' or 'Google Maps'.
     */
    private function getListDataSource($listId) {
        $stmt = $this->mysqli->prepare($this->tagSql("SELECT DataSource FROM BusinessDirectoryList WHERE Id = ?"));
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        $stmt->bind_param("i", $listId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$row) {
            throw new Exception("List not found");
        }
        return $row['DataSource'] ?? 'Companies Office';
    }

    /**
     * Get sync status for a directory list.
     * Returns TimeLastSync, total count, new count, updated count.
     */
    public function getSyncStatus($listId) {
        $stmt = $this->mysqli->prepare($this->tagSql("
            SELECT bdl.Id, bdl.Name, bdl.TimeLastSync,
                   (SELECT COUNT(*) FROM BusinessDirectoryListBusiness bdlb
                    WHERE bdlb.BusinessDirectoryListId = bdl.Id
                      AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)) AS TotalBusinesses
            FROM BusinessDirectoryList bdl
            WHERE bdl.Id = ?
        "));
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        $stmt->bind_param("i", $listId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) {
            throw new Exception("Directory list not found");
        }

        $timeLastSync = $row['TimeLastSync'];
        $totalBusinesses = (int)$row['TotalBusinesses'];

        // Count businesses never synced (no DirectoryId)
        $newCount = $this->getUnsyncedCount($listId);

        // Count businesses updated since last sync
        $updatedCount = 0;
        if ($timeLastSync) {
            $updatedCount = $this->getUpdatedSinceCount($listId, $timeLastSync);
        }

        return [
            'list_id'            => (int)$row['Id'],
            'list_name'          => $row['Name'],
            'time_last_sync'     => $timeLastSync,
            'total_businesses'   => $totalBusinesses,
            'new_count'          => $newCount,
            'updated_count'      => $updatedCount,
        ];
    }

    /**
     * Count businesses in a list that have never been synced to Apollo.
     */
    private function getUnsyncedCount($listId) {
        $stmt = $this->mysqli->prepare($this->tagSql("
            SELECT COUNT(*) as cnt
            FROM BusinessDirectoryListBusiness bdlb
            WHERE bdlb.BusinessDirectoryListId = ?
              AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
              AND (bdlb.DirectoryId IS NULL OR bdlb.DirectoryId = '')
        "));
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        $stmt->bind_param("i", $listId);
        $stmt->execute();
        $count = (int)$stmt->get_result()->fetch_assoc()['cnt'];
        $stmt->close();
        return $count;
    }

    /**
     * Count businesses updated after TimeLastSync that already have a DirectoryId.
     */
    private function getUpdatedSinceCount($listId, $timeLastSync) {
        $stmt = $this->mysqli->prepare($this->tagSql("
            SELECT COUNT(*) as cnt
            FROM BusinessDirectoryListBusiness bdlb
            WHERE bdlb.BusinessDirectoryListId = ?
              AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
              AND bdlb.DirectoryId IS NOT NULL
              AND bdlb.DirectoryId <> ''
              AND (bdlb.TimeInserted > ? OR bdlb.TimeUpdated > ?)
        "));
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        $stmt->bind_param("iss", $listId, $timeLastSync, $timeLastSync);
        $stmt->execute();
        $count = (int)$stmt->get_result()->fetch_assoc()['cnt'];
        $stmt->close();
        return $count;
    }

    /**
     * Get the next business to sync to Apollo.
     * If $isUpdate is true, gets businesses that were already synced but updated since last sync.
     * If false, gets businesses that have never been synced.
     */
    public function getNextBusinessToSync($listId, $isUpdate = false) {
        $dataSource = $this->getListDataSource($listId);
        $isGM = $dataSource === 'Google Maps';

        if ($isUpdate) {
            // Get the TimeLastSync for comparison
            $listStmt = $this->mysqli->prepare($this->tagSql("SELECT TimeLastSync FROM BusinessDirectoryList WHERE Id = ?"));
            $listStmt->bind_param("i", $listId);
            $listStmt->execute();
            $listRow = $listStmt->get_result()->fetch_assoc();
            $listStmt->close();

            if (!$listRow || !$listRow['TimeLastSync']) {
                return ['complete' => true];
            }

            $timeLastSync = $listRow['TimeLastSync'];

            if ($isGM) {
                $stmt = $this->mysqli->prepare($this->tagSql("
                    SELECT bdlb.Id, bdlb.GoogleMapsId, bdlb.DirectoryId,
                           g.name AS ENTITYNAME,
                           CONCAT_WS(', ', NULLIF(g.unit_suite,''), g.street_address) AS ADDRESS1,
                           g.suburb AS ADDRESS2, g.city AS ADDRESS3, '' AS ADDRESS4,
                           g.post_code AS POSTCODE, g.country AS COUNTRY, g.website AS WEBSITE
                    FROM BusinessDirectoryListBusiness bdlb
                    JOIN google_maps_entities g ON g.id = bdlb.GoogleMapsId COLLATE utf8mb4_unicode_ci
                    WHERE bdlb.BusinessDirectoryListId = ?
                      AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                      AND bdlb.DirectoryId IS NOT NULL
                      AND bdlb.DirectoryId <> ''
                      AND (bdlb.TimeInserted > ? OR bdlb.TimeUpdated > ?)
                    LIMIT 1
                "));
            } else {
                $stmt = $this->mysqli->prepare($this->tagSql("
                    SELECT bdlb.Id, bdlb.NZBN, bdlb.DirectoryId,
                           a.ENTITYNAME, a.ADDRESS1, a.ADDRESS2, a.ADDRESS3, a.ADDRESS4, a.POSTCODE, a.COUNTRY,
                           w.WEBSITE
                    FROM BusinessDirectoryListBusiness bdlb
                    JOIN nzbn_registered_office_address a ON a.NZBN = CAST(bdlb.NZBN AS UNSIGNED)
                    LEFT JOIN nzbn_websites w ON w.NZBN = CAST(bdlb.NZBN AS UNSIGNED)
                    WHERE bdlb.BusinessDirectoryListId = ?
                      AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                      AND bdlb.DirectoryId IS NOT NULL
                      AND bdlb.DirectoryId <> ''
                      AND (bdlb.TimeInserted > ? OR bdlb.TimeUpdated > ?)
                    LIMIT 1
                "));
            }
            if (!$stmt) {
                throw new Exception("SQL prepare failed: " . $this->mysqli->error);
            }
            $stmt->bind_param("iss", $listId, $timeLastSync, $timeLastSync);
        } else {
            if ($isGM) {
                $stmt = $this->mysqli->prepare($this->tagSql("
                    SELECT bdlb.Id, bdlb.GoogleMapsId, bdlb.DirectoryId,
                           g.name AS ENTITYNAME,
                           CONCAT_WS(', ', NULLIF(g.unit_suite,''), g.street_address) AS ADDRESS1,
                           g.suburb AS ADDRESS2, g.city AS ADDRESS3, '' AS ADDRESS4,
                           g.post_code AS POSTCODE, g.country AS COUNTRY, g.website AS WEBSITE
                    FROM BusinessDirectoryListBusiness bdlb
                    JOIN google_maps_entities g ON g.id = bdlb.GoogleMapsId COLLATE utf8mb4_unicode_ci
                    WHERE bdlb.BusinessDirectoryListId = ?
                      AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                      AND (bdlb.DirectoryId IS NULL OR bdlb.DirectoryId = '')
                    LIMIT 1
                "));
            } else {
                $stmt = $this->mysqli->prepare($this->tagSql("
                    SELECT bdlb.Id, bdlb.NZBN, bdlb.DirectoryId,
                           a.ENTITYNAME, a.ADDRESS1, a.ADDRESS2, a.ADDRESS3, a.ADDRESS4, a.POSTCODE, a.COUNTRY,
                           w.WEBSITE
                    FROM BusinessDirectoryListBusiness bdlb
                    JOIN nzbn_registered_office_address a ON a.NZBN = CAST(bdlb.NZBN AS UNSIGNED)
                    LEFT JOIN nzbn_websites w ON w.NZBN = CAST(bdlb.NZBN AS UNSIGNED)
                    WHERE bdlb.BusinessDirectoryListId = ?
                      AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                      AND (bdlb.DirectoryId IS NULL OR bdlb.DirectoryId = '')
                    LIMIT 1
                "));
            }
            if (!$stmt) {
                throw new Exception("SQL prepare failed: " . $this->mysqli->error);
            }
            $stmt->bind_param("i", $listId);
        }

        if (!$stmt->execute()) {
            throw new Exception("Query failed: " . $stmt->error);
        }

        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) {
            $this->updateLastSync($listId);
            return ['complete' => true];
        }

        return [
            'complete'       => false,
            'id'             => (int)$row['Id'],
            'nzbn'           => $row['NZBN'] ?? ($row['GoogleMapsId'] ?? null),
            'directory_id'   => $row['DirectoryId'],
            'business_name'  => mb_convert_encoding($row['ENTITYNAME'], 'UTF-8', 'UTF-8'),
            'address1'       => $row['ADDRESS1'],
            'address2'       => $row['ADDRESS2'],
            'address3'       => $row['ADDRESS3'],
            'address4'       => $row['ADDRESS4'],
            'postcode'       => $row['POSTCODE'],
            'country'        => $row['COUNTRY'],
            'website'        => $row['WEBSITE'],
        ];
    }

    /**
     * Save Apollo account ID and organization ID to BusinessDirectoryListBusiness.
     */
    public function saveApolloAccountId($businessRowId, $accountId, $organizationId = null) {
        $stmt = $this->mysqli->prepare("UPDATE BusinessDirectoryListBusiness SET DirectoryId = ?, DirectoryGeneralOrganizationId = ?, TimeUpdated = NOW() WHERE Id = ?");
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        $stmt->bind_param("ssi", $accountId, $organizationId, $businessRowId);
        if (!$stmt->execute()) {
            throw new Exception("Update failed: " . $stmt->error);
        }
        $stmt->close();
    }

    /**
     * Update TimeLastSync on the directory list.
     */
    public function updateLastSync($listId) {
        $stmt = $this->mysqli->prepare("UPDATE BusinessDirectoryList SET TimeLastSync = NOW() WHERE Id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $listId);
            $stmt->execute();
            $stmt->close();
        }
    }

    /**
     * Call Apollo API via cURL.
     */
    public function apolloRequest($method, $endpoint, $data = null, $timeout = 30) {
        $apikey = $this->config['apollo']['apikey'] ?? '';
        $baseUrl = rtrim($this->config['apollo']['base_url'] ?? 'https://api.apollo.io/v1', '/');

        if (empty($apikey)) {
            throw new Exception("Apollo API key not configured");
        }

        $url = $baseUrl . $endpoint;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Cache-Control: no-cache',
                'X-Api-Key: ' . $apikey,
            ],
        ]);

        if ($method === 'GET') {
            curl_setopt($ch, CURLOPT_HTTPGET, true);
        } elseif ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($data !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            }
        } elseif ($method === 'PUT' || $method === 'PATCH') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
            if ($data !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            }
        }

        $resp = curl_exec($ch);
        $err = curl_errno($ch);
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($err !== 0) {
            throw new Exception("Apollo API cURL error: " . $curlError);
        }

        $body = json_decode($resp, true);

        if ($code < 200 || $code >= 300) {
            $msg = 'Apollo API error (HTTP ' . $code . ')';
            if (isset($body['message'])) {
                $msg .= ': ' . $body['message'];
            } elseif (isset($body['error'])) {
                $msg .= ': ' . (is_string($body['error']) ? $body['error'] : json_encode($body['error']));
            } elseif ($resp) {
                $msg .= ': ' . substr($resp, 0, 300);
            }
            throw new Exception($msg);
        }

        return $body;
    }

    /**
     * Fetch all labels from Apollo.io.
     * Returns an array of ['id' => ..., 'name' => ...].
     */
    public function getApolloLists() {
        $labelsResp = $this->apolloRequest('GET', '/labels');
        $labels = is_array($labelsResp) && isset($labelsResp['labels']) ? $labelsResp['labels'] : (is_array($labelsResp) ? $labelsResp : []);

        $result = [];
        foreach ($labels as $label) {
            if (isset($label['id']) && isset($label['name'])) {
                $result[] = [
                    'id'   => $label['id'],
                    'name' => $label['name'],
                ];
            }
        }
        return $result;
    }

    /**
     * Get the label ID for a given label name from Apollo.
     * Returns null if not found.
     */
    public function getLabelIdByName($labelName) {
        $labelsResp = $this->apolloRequest('GET', '/labels');
        $labels = is_array($labelsResp) && isset($labelsResp['labels']) ? $labelsResp['labels'] : (is_array($labelsResp) ? $labelsResp : []);
        $normalized = strtolower(trim($labelName));
        foreach ($labels as $label) {
            if (isset($label['name']) && strtolower(trim($label['name'])) === $normalized) {
                return $label['id'] ?? null;
            }
        }
        return null;
    }

    /**
     * Get all synced accounts (with DirectoryId) for a directory list from the local DB.
     */
    public function getSyncedAccounts($listId) {
        $dataSource = $this->getListDataSource($listId);

        if ($dataSource === 'Google Maps') {
            $stmt = $this->mysqli->prepare($this->tagSql("
                SELECT bdlb.Id, bdlb.GoogleMapsId AS NZBN, bdlb.DirectoryId, g.name AS ENTITYNAME
                FROM BusinessDirectoryListBusiness bdlb
                JOIN google_maps_entities g ON g.id = bdlb.GoogleMapsId COLLATE utf8mb4_unicode_ci
                WHERE bdlb.BusinessDirectoryListId = ?
                  AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                  AND bdlb.DirectoryId IS NOT NULL
                  AND bdlb.DirectoryId <> ''
                ORDER BY g.name ASC
            "));
        } else {
            $stmt = $this->mysqli->prepare($this->tagSql("
                SELECT bdlb.Id, bdlb.NZBN, bdlb.DirectoryId, a.ENTITYNAME
                FROM BusinessDirectoryListBusiness bdlb
                JOIN nzbn_registered_office_address a ON a.NZBN = CAST(bdlb.NZBN AS UNSIGNED)
                WHERE bdlb.BusinessDirectoryListId = ?
                  AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                  AND bdlb.DirectoryId IS NOT NULL
                  AND bdlb.DirectoryId <> ''
                ORDER BY a.ENTITYNAME ASC
            "));
        }
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        $stmt->bind_param("i", $listId);
        if (!$stmt->execute()) {
            throw new Exception("Query failed: " . $stmt->error);
        }
        $result = $stmt->get_result();
        $accounts = [];
        while ($row = $result->fetch_assoc()) {
            $accounts[] = [
                'id'            => (int)$row['Id'],
                'nzbn'          => $row['NZBN'],
                'apollo_id'     => $row['DirectoryId'],
                'business_name' => mb_convert_encoding($row['ENTITYNAME'], 'UTF-8', 'UTF-8'),
            ];
        }
        $stmt->close();
        return $accounts;
    }

    /**
     * Fetch an account from Apollo and check if it has the given label ID.
     * Returns ['has_label' => bool, 'account' => array|null].
     */
    public function checkAccountLabel($apolloId, $labelId) {
        try {
            $resp = $this->apolloRequest('GET', '/accounts/' . urlencode($apolloId));
            $account = $resp['account'] ?? $resp;
            $accountLabels = $account['label_ids'] ?? [];
            return [
                'has_label' => in_array($labelId, $accountLabels),
                'account'   => $account,
            ];
        } catch (Exception $e) {
            return [
                'has_label' => false,
                'account'   => null,
                'error'     => $e->getMessage(),
            ];
        }
    }

    /**
     * Add a label to an account via PATCH.
     */
    public function addLabelToAccount($apolloId, $labelName) {
        return $this->apolloRequest('PATCH', '/accounts/' . urlencode($apolloId), [
            'label_names' => [$labelName],
        ]);
    }

    /**
     * Get a batch of businesses to sync to Apollo.
     * Returns an array of business rows, or ['complete' => true] if none remain.
     */
    public function getNextBatchToSync($listId, $isUpdate = false, $batchSize = 25) {
        $batchSize = max(1, min(100, (int)$batchSize));
        $dataSource = $this->getListDataSource($listId);
        $isGM = $dataSource === 'Google Maps';

        if ($isUpdate) {
            $listStmt = $this->mysqli->prepare($this->tagSql("SELECT TimeLastSync FROM BusinessDirectoryList WHERE Id = ?"));
            $listStmt->bind_param("i", $listId);
            $listStmt->execute();
            $listRow = $listStmt->get_result()->fetch_assoc();
            $listStmt->close();

            if (!$listRow || !$listRow['TimeLastSync']) {
                return ['complete' => true, 'businesses' => []];
            }

            $timeLastSync = $listRow['TimeLastSync'];

            if ($isGM) {
                $stmt = $this->mysqli->prepare($this->tagSql("
                    SELECT bdlb.Id, bdlb.GoogleMapsId, bdlb.DirectoryId,
                           g.name AS ENTITYNAME,
                           CONCAT_WS(', ', NULLIF(g.unit_suite,''), g.street_address) AS ADDRESS1,
                           g.suburb AS ADDRESS2, g.city AS ADDRESS3, '' AS ADDRESS4,
                           g.post_code AS POSTCODE, g.country AS COUNTRY, g.website AS WEBSITE
                    FROM BusinessDirectoryListBusiness bdlb
                    JOIN google_maps_entities g ON g.id = bdlb.GoogleMapsId COLLATE utf8mb4_unicode_ci
                    WHERE bdlb.BusinessDirectoryListId = ?
                      AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                      AND bdlb.DirectoryId IS NOT NULL
                      AND bdlb.DirectoryId <> ''
                      AND (bdlb.TimeInserted > ? OR bdlb.TimeUpdated > ?)
                    LIMIT ?
                "));
            } else {
                $stmt = $this->mysqli->prepare($this->tagSql("
                    SELECT bdlb.Id, bdlb.NZBN, bdlb.DirectoryId,
                           a.ENTITYNAME, a.ADDRESS1, a.ADDRESS2, a.ADDRESS3, a.ADDRESS4, a.POSTCODE, a.COUNTRY,
                           w.WEBSITE
                    FROM BusinessDirectoryListBusiness bdlb
                    JOIN nzbn_registered_office_address a ON a.NZBN = CAST(bdlb.NZBN AS UNSIGNED)
                    LEFT JOIN nzbn_websites w ON w.NZBN = CAST(bdlb.NZBN AS UNSIGNED)
                    WHERE bdlb.BusinessDirectoryListId = ?
                      AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                      AND bdlb.DirectoryId IS NOT NULL
                      AND bdlb.DirectoryId <> ''
                      AND (bdlb.TimeInserted > ? OR bdlb.TimeUpdated > ?)
                    LIMIT ?
                "));
            }
            if (!$stmt) {
                throw new Exception("SQL prepare failed: " . $this->mysqli->error);
            }
            $stmt->bind_param("issi", $listId, $timeLastSync, $timeLastSync, $batchSize);
        } else {
            if ($isGM) {
                $stmt = $this->mysqli->prepare($this->tagSql("
                    SELECT bdlb.Id, bdlb.GoogleMapsId, bdlb.DirectoryId,
                           g.name AS ENTITYNAME,
                           CONCAT_WS(', ', NULLIF(g.unit_suite,''), g.street_address) AS ADDRESS1,
                           g.suburb AS ADDRESS2, g.city AS ADDRESS3, '' AS ADDRESS4,
                           g.post_code AS POSTCODE, g.country AS COUNTRY, g.website AS WEBSITE
                    FROM BusinessDirectoryListBusiness bdlb
                    JOIN google_maps_entities g ON g.id = bdlb.GoogleMapsId COLLATE utf8mb4_unicode_ci
                    WHERE bdlb.BusinessDirectoryListId = ?
                      AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                      AND (bdlb.DirectoryId IS NULL OR bdlb.DirectoryId = '')
                    LIMIT ?
                "));
            } else {
                $stmt = $this->mysqli->prepare($this->tagSql("
                    SELECT bdlb.Id, bdlb.NZBN, bdlb.DirectoryId,
                           a.ENTITYNAME, a.ADDRESS1, a.ADDRESS2, a.ADDRESS3, a.ADDRESS4, a.POSTCODE, a.COUNTRY,
                           w.WEBSITE
                    FROM BusinessDirectoryListBusiness bdlb
                    JOIN nzbn_registered_office_address a ON a.NZBN = CAST(bdlb.NZBN AS UNSIGNED)
                    LEFT JOIN nzbn_websites w ON w.NZBN = CAST(bdlb.NZBN AS UNSIGNED)
                    WHERE bdlb.BusinessDirectoryListId = ?
                      AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                      AND (bdlb.DirectoryId IS NULL OR bdlb.DirectoryId = '')
                    LIMIT ?
                "));
            }
            if (!$stmt) {
                throw new Exception("SQL prepare failed: " . $this->mysqli->error);
            }
            $stmt->bind_param("ii", $listId, $batchSize);
        }

        if (!$stmt->execute()) {
            throw new Exception("Query failed: " . $stmt->error);
        }

        $result = $stmt->get_result();
        $businesses = [];
        while ($row = $result->fetch_assoc()) {
            $businesses[] = [
                'id'             => (int)$row['Id'],
                'nzbn'           => $row['NZBN'] ?? ($row['GoogleMapsId'] ?? null),
                'directory_id'   => $row['DirectoryId'],
                'business_name'  => mb_convert_encoding($row['ENTITYNAME'], 'UTF-8', 'UTF-8'),
                'address1'       => $row['ADDRESS1'],
                'address2'       => $row['ADDRESS2'],
                'address3'       => $row['ADDRESS3'],
                'address4'       => $row['ADDRESS4'],
                'postcode'       => $row['POSTCODE'],
                'country'        => $row['COUNTRY'],
                'website'        => $row['WEBSITE'],
            ];
        }
        $stmt->close();

        if (empty($businesses)) {
            $this->updateLastSync($listId);
            return ['complete' => true, 'businesses' => []];
        }

        return ['complete' => false, 'businesses' => $businesses];
    }

    /**
     * Bulk save Apollo account IDs and organization IDs.
     * $mappings is an array of ['row_id' => int, 'account_id' => string, 'organization_id' => string|null].
     */
    public function saveApolloAccountIds($mappings) {
        if (empty($mappings)) return;

        $this->mysqli->begin_transaction();
        try {
            $stmt = $this->mysqli->prepare("UPDATE BusinessDirectoryListBusiness SET DirectoryId = ?, DirectoryGeneralOrganizationId = ?, TimeUpdated = NOW() WHERE Id = ?");
            if (!$stmt) {
                throw new Exception("SQL prepare failed: " . $this->mysqli->error);
            }
            foreach ($mappings as $map) {
                $orgId = $map['organization_id'] ?? null;
                $stmt->bind_param("ssi", $map['account_id'], $orgId, $map['row_id']);
                if (!$stmt->execute()) {
                    throw new Exception("Update failed for row " . $map['row_id'] . ": " . $stmt->error);
                }
            }
            $stmt->close();
            $this->mysqli->commit();
        } catch (Exception $e) {
            $this->mysqli->rollback();
            throw $e;
        }
    }

    /**
     * Save only the organization ID for a business that already has a DirectoryId.
     */
    public function saveOrganizationId($businessRowId, $organizationId) {
        $stmt = $this->mysqli->prepare("UPDATE BusinessDirectoryListBusiness SET DirectoryGeneralOrganizationId = ?, TimeUpdated = NOW() WHERE Id = ?");
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        $stmt->bind_param("si", $organizationId, $businessRowId);
        if (!$stmt->execute()) {
            throw new Exception("Update failed: " . $stmt->error);
        }
        $stmt->close();
    }

    // ---- People Sync Methods ----

    /**
     * Get people sync status for a directory list.
     * Returns count of businesses pending people sync and total synced.
     */
    public function getPeopleSyncStatus($listId) {
        // Count businesses that have an Apollo ID but haven't had people synced
        $stmt = $this->mysqli->prepare($this->tagSql("
            SELECT
                (SELECT COUNT(*) FROM BusinessDirectoryListBusiness bdlb
                 WHERE bdlb.BusinessDirectoryListId = ?
                   AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                   AND bdlb.DirectoryId IS NOT NULL AND bdlb.DirectoryId <> ''
                   AND bdlb.TimeLastPeopleSync IS NULL) AS pending_count,
                (SELECT COUNT(*) FROM BusinessDirectoryListBusiness bdlb
                 WHERE bdlb.BusinessDirectoryListId = ?
                   AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                   AND bdlb.DirectoryId IS NOT NULL AND bdlb.DirectoryId <> '') AS total_synced
        "));
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        $stmt->bind_param("ii", $listId, $listId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return [
            'pending_count' => (int)$row['pending_count'],
            'total_synced'  => (int)$row['total_synced'],
        ];
    }

    /**
     * Get the next business that needs people synced.
     * Returns null if all businesses have been synced.
     */
    public function getNextBusinessForPeopleSync($listId) {
        $dataSource = $this->getListDataSource($listId);

        if ($dataSource === 'Google Maps') {
            $stmt = $this->mysqli->prepare($this->tagSql("
                SELECT bdlb.Id, bdlb.GoogleMapsId AS NZBN, bdlb.DirectoryId, bdlb.DirectoryGeneralOrganizationId,
                       g.name AS ENTITYNAME,
                       CONCAT_WS(', ', NULLIF(g.unit_suite,''), g.street_address) AS ADDRESS1,
                       g.suburb AS ADDRESS2, g.city AS ADDRESS3, '' AS ADDRESS4,
                       g.post_code AS POSTCODE, g.country AS COUNTRY
                FROM BusinessDirectoryListBusiness bdlb
                JOIN google_maps_entities g ON g.id = bdlb.GoogleMapsId COLLATE utf8mb4_unicode_ci
                WHERE bdlb.BusinessDirectoryListId = ?
                  AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                  AND bdlb.DirectoryId IS NOT NULL AND bdlb.DirectoryId <> ''
                  AND bdlb.TimeLastPeopleSync IS NULL
                LIMIT 1
            "));
        } else {
            $stmt = $this->mysqli->prepare($this->tagSql("
                SELECT bdlb.Id, bdlb.NZBN, bdlb.DirectoryId, bdlb.DirectoryGeneralOrganizationId,
                       a.ENTITYNAME, a.ADDRESS1, a.ADDRESS2, a.ADDRESS3, a.ADDRESS4, a.POSTCODE, a.COUNTRY
                FROM BusinessDirectoryListBusiness bdlb
                JOIN nzbn_registered_office_address a ON a.NZBN = CAST(bdlb.NZBN AS UNSIGNED)
                WHERE bdlb.BusinessDirectoryListId = ?
                  AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                  AND bdlb.DirectoryId IS NOT NULL AND bdlb.DirectoryId <> ''
                  AND bdlb.TimeLastPeopleSync IS NULL
                LIMIT 1
            "));
        }
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        $stmt->bind_param("i", $listId);
        if (!$stmt->execute()) {
            throw new Exception("Query failed: " . $stmt->error);
        }
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) {
            return null;
        }

        $addressParts = array_filter([
            $row['ADDRESS1'], $row['ADDRESS2'], $row['ADDRESS3'], $row['ADDRESS4']
        ]);

        return [
            'id'              => (int)$row['Id'],
            'nzbn'            => $row['NZBN'],
            'directory_id'    => $row['DirectoryId'],
            'organization_id' => $row['DirectoryGeneralOrganizationId'],
            'business_name'   => mb_convert_encoding($row['ENTITYNAME'], 'UTF-8', 'UTF-8'),
            'address'         => implode(', ', $addressParts),
            'postcode'        => $row['POSTCODE'],
            'country'         => $row['COUNTRY'],
        ];
    }

    /**
     * Batch UPSERT people into BusinessDirectoryListApolloPeople.
     * Uses INSERT ... ON DUPLICATE KEY UPDATE keyed on (BusinessDirectoryListBusinessId, ApolloPersonId).
     */
    public function insertApolloPeople($bdlbId, $people) {
        if (empty($people)) return 0;

        $inserted = 0;
        foreach ($people as $person) {
            $apolloPersonId = $person['id'] ?? null;
            if (empty($apolloPersonId)) continue;

            $stmt = $this->mysqli->prepare("
                INSERT INTO BusinessDirectoryListApolloPeople (
                    BusinessDirectoryListBusinessId, ApolloPersonId, ApolloOrganizationId,
                    FirstName, LastName, FullName, Title, Seniority, Departments,
                    LinkedinUrl, TwitterUrl, FacebookUrl, GithubUrl, PersonalWebsiteUrl,
                    OrganizationName, OrganizationDomain, OrganizationWebsiteUrl,
                    City, State, Country, PersonLocationRaw,
                    EmailStatus, PhoneStatus,
                    ApolloSource, RawApolloJson
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    FirstName = VALUES(FirstName),
                    LastName = VALUES(LastName),
                    FullName = VALUES(FullName),
                    Title = VALUES(Title),
                    Seniority = VALUES(Seniority),
                    Departments = VALUES(Departments),
                    LinkedinUrl = VALUES(LinkedinUrl),
                    TwitterUrl = VALUES(TwitterUrl),
                    FacebookUrl = VALUES(FacebookUrl),
                    GithubUrl = VALUES(GithubUrl),
                    PersonalWebsiteUrl = VALUES(PersonalWebsiteUrl),
                    OrganizationName = VALUES(OrganizationName),
                    OrganizationDomain = VALUES(OrganizationDomain),
                    OrganizationWebsiteUrl = VALUES(OrganizationWebsiteUrl),
                    City = VALUES(City),
                    State = VALUES(State),
                    Country = VALUES(Country),
                    PersonLocationRaw = VALUES(PersonLocationRaw),
                    EmailStatus = VALUES(EmailStatus),
                    PhoneStatus = VALUES(PhoneStatus),
                    ApolloSource = VALUES(ApolloSource),
                    RawApolloJson = VALUES(RawApolloJson)
            ");
            if (!$stmt) {
                throw new Exception("SQL prepare failed: " . $this->mysqli->error);
            }

            $org = $person['organization'] ?? [];
            $departments = !empty($person['departments']) ? json_encode($person['departments']) : null;
            $locationParts = array_filter([$person['city'] ?? null, $person['state'] ?? null, $person['country'] ?? null]);
            $locationRaw = !empty($locationParts) ? implode(', ', $locationParts) : null;
            $rawJson = json_encode($person);
            $apolloOrgId = $person['organization_id'] ?? ($org['id'] ?? null);
            $orgName = $org['name'] ?? ($person['organization_name'] ?? null);
            $orgDomain = $org['primary_domain'] ?? ($person['organization']['primary_domain'] ?? null);
            $orgWebsite = $org['website_url'] ?? null;
            $firstName = $person['first_name'] ?? null;
            $lastName = $person['last_name'] ?? null;
            $fullName = $person['name'] ?? null;
            $title = $person['title'] ?? null;
            $seniority = $person['seniority'] ?? null;
            $linkedin = $person['linkedin_url'] ?? null;
            $twitter = $person['twitter_url'] ?? null;
            $facebook = $person['facebook_url'] ?? null;
            $github = $person['github_url'] ?? null;
            $personalWeb = $person['personal_website_url'] ?? null;
            $city = $person['city'] ?? null;
            $state = $person['state'] ?? null;
            $country = $person['country'] ?? null;
            $emailStatus = $person['email_status'] ?? null;
            $phoneStatus = $person['phone_status'] ?? null;
            $source = 'mixed_people_search';

            $stmt->bind_param(
                "issssssssssssssssssssssss",
                $bdlbId, $apolloPersonId, $apolloOrgId,
                $firstName, $lastName, $fullName, $title, $seniority, $departments,
                $linkedin, $twitter, $facebook, $github, $personalWeb,
                $orgName, $orgDomain, $orgWebsite,
                $city, $state, $country, $locationRaw,
                $emailStatus, $phoneStatus,
                $source, $rawJson
            );

            if (!$stmt->execute()) {
                throw new Exception("Insert failed: " . $stmt->error);
            }
            $inserted++;
            $stmt->close();
        }

        return $inserted;
    }

    /**
     * Mark a business as having completed people sync.
     */
    public function markPeopleSynced($bdlbId) {
        $stmt = $this->mysqli->prepare("UPDATE BusinessDirectoryListBusiness SET TimeLastPeopleSync = NOW() WHERE Id = ?");
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        $stmt->bind_param("i", $bdlbId);
        if (!$stmt->execute()) {
            throw new Exception("Update failed: " . $stmt->error);
        }
        $stmt->close();
    }

    public function close() {
        if ($this->mysqli) {
            $this->mysqli->close();
        }
    }
}
