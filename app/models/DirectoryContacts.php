<?php

require_once __DIR__ . '/PageSession.php';

class DirectoryContacts {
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
     * Look up the DataSource for a given directory list.
     * Returns 'Companies Office' or 'Google Maps'.
     */
    public function getDataSource($listId) {
        $stmt = $this->mysqli->prepare($this->tagSql(
            "SELECT DataSource FROM BusinessDirectoryList WHERE Id = ?"
        ));
        if (!$stmt) throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        $stmt->bind_param('i', $listId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ? $row['DataSource'] : 'Companies Office';
    }

    /**
     * Build the business-name JOIN clause depending on data source.
     * For Companies Office: subquery on nzbn_registered_office_address joined via bdlb.NZBN
     * For Google Maps: google_maps_entities joined via bdlb.GoogleMapsId
     */
    private function businessJoin($dataSource) {
        if ($dataSource === 'Google Maps') {
            return "JOIN google_maps_entities a ON a.id = bdlb.GoogleMapsId COLLATE utf8mb4_unicode_ci";
        }
        return "JOIN (
                SELECT NZBN, ENTITYNAME FROM nzbn_registered_office_address GROUP BY NZBN
            ) a ON a.NZBN = CAST(bdlb.NZBN AS UNSIGNED)";
    }

    /**
     * Return the SQL column expression for business name depending on data source.
     */
    private function businessNameCol($dataSource) {
        return $dataSource === 'Google Maps' ? 'a.name' : 'a.ENTITYNAME';
    }

    /**
     * Get paginated contacts for a directory list.
     */
    public function getContactsByList($listId, $page = 1, $perPage = 50, $search = '', $filters = []) {
        $page    = max(1, (int)$page);
        $perPage = max(1, min(500, (int)$perPage));
        $offset  = ($page - 1) * $perPage;

        $dataSource = $this->getDataSource($listId);
        $bizJoin    = $this->businessJoin($dataSource);
        $bizNameCol = $this->businessNameCol($dataSource);

        $where  = "bdlb.BusinessDirectoryListId = ? AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)";
        $params = [$listId];
        $types  = 'i';

        // Freeform search (AND across all text fields)
        if (!empty($search)) {
            $like = '%' . $search . '%';
            $where .= " AND (p.FirstName LIKE ? OR p.LastName LIKE ? OR p.Title LIKE ? OR {$bizNameCol} LIKE ? OR p.City LIKE ? OR p.Country LIKE ?)";
            $params = array_merge($params, [$like, $like, $like, $like, $like, $like]);
            $types .= 'ssssss';
        }

        // Structured filters: each block AND'd, values within block OR'd
        $allowedColumns = [
            'business_name' => $bizNameCol,
            'first_name'    => 'p.FirstName',
            'last_name'     => 'p.LastName',
            'title'         => 'p.Title',
            'seniority'     => 'p.Seniority',
            'city'          => 'p.City',
        ];

        if (is_array($filters)) {
            foreach ($filters as $filter) {
                $field  = $filter['field'] ?? '';
                $values = $filter['values'] ?? [];

                // Boolean filter: enriched
                if ($field === 'enriched') {
                    $val = is_array($values) && !empty($values) ? $values[0] : 'yes';
                    $where .= $val === 'no' ? " AND p.TimeEnriched IS NULL" : " AND p.TimeEnriched IS NOT NULL";
                    continue;
                }

                // Numeric filter: people_count (contacts per business)
                if ($field === 'people_count' && is_array($values) && !empty($values)) {
                    $raw = $values[0];
                    if (preg_match('/^(>=|<=|=)(\d+)$/', $raw, $m)) {
                        $op  = $m[1];
                        $num = (int)$m[2];
                        $where .= " AND bdlb.Id IN (
                            SELECT pc_sub.BusinessDirectoryListBusinessId
                            FROM BusinessDirectoryListApolloPeople pc_sub
                            GROUP BY pc_sub.BusinessDirectoryListBusinessId
                            HAVING COUNT(*) {$op} ?
                        )";
                        $params[] = $num;
                        $types   .= 'i';
                    }
                    continue;
                }

                if (!isset($allowedColumns[$field]) || !is_array($values) || empty($values)) continue;

                $col = $allowedColumns[$field];
                $orParts = [];
                foreach ($values as $val) {
                    $sqlVal = str_replace('*', '%', (string)$val);
                    if (strpos($sqlVal, '%') === false) {
                        $sqlVal = '%' . $sqlVal . '%';
                    }
                    $orParts[] = "{$col} LIKE ?";
                    $params[] = $sqlVal;
                    $types .= 's';
                }
                $where .= " AND (" . implode(' OR ', $orParts) . ")";
            }
        }

        // Count query
        $countSql = "
            SELECT COUNT(*) as total
            FROM BusinessDirectoryListApolloPeople p
            JOIN BusinessDirectoryListBusiness bdlb ON p.BusinessDirectoryListBusinessId = bdlb.Id
            {$bizJoin}
            WHERE {$where}
        ";
        $countStmt = $this->mysqli->prepare($this->tagSql($countSql));
        if (!$countStmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        $countStmt->bind_param($types, ...$params);
        $countStmt->execute();
        $total = (int)$countStmt->get_result()->fetch_assoc()['total'];
        $countStmt->close();

        // Data query
        $isGM = $dataSource === 'Google Maps';
        $bizIdCol = $isGM ? 'bdlb.GoogleMapsId' : 'bdlb.NZBN';
        $logoJoin = $isGM
            ? "LEFT JOIN (
                SELECT GoogleMapsEntitiesId, Logo
                FROM WebsiteDownload
                WHERE Type = 'Google Maps' AND Logo IS NOT NULL AND LENGTH(Logo) > 0
                GROUP BY GoogleMapsEntitiesId
            ) wd ON wd.GoogleMapsEntitiesId = bdlb.GoogleMapsId"
            : "LEFT JOIN (
                SELECT NZBN, Logo
                FROM WebsiteDownload
                WHERE Type = 'Companies Office' AND Logo IS NOT NULL AND LENGTH(Logo) > 0
                GROUP BY NZBN
            ) wd ON wd.NZBN = bdlb.NZBN";

        $dataSql = "
            SELECT
                p.Id,
                p.FirstName,
                p.LastName,
                p.FullName,
                p.Title,
                p.Seniority,
                p.City,
                p.State,
                p.Country,
                p.LinkedinUrl,
                p.Email,
                p.DirectPhone,
                {$bizNameCol} AS BusinessName,
                {$bizIdCol} AS BusinessId,
                CASE WHEN wd.Logo IS NOT NULL AND LENGTH(wd.Logo) > 0 THEN 1 ELSE 0 END AS has_logo
            FROM BusinessDirectoryListApolloPeople p
            JOIN BusinessDirectoryListBusiness bdlb ON p.BusinessDirectoryListBusinessId = bdlb.Id
            {$bizJoin}
            {$logoJoin}
            WHERE {$where}
            ORDER BY {$bizNameCol} ASC, p.LastName ASC, p.FirstName ASC
            LIMIT ? OFFSET ?
        ";
        $dataTypes = $types . 'ii';
        $dataParams = array_merge($params, [$perPage, $offset]);

        $dataStmt = $this->mysqli->prepare($this->tagSql($dataSql));
        if (!$dataStmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        $dataStmt->bind_param($dataTypes, ...$dataParams);
        $dataStmt->execute();
        $result = $dataStmt->get_result();

        $contacts = [];
        while ($row = $result->fetch_assoc()) {
            $contacts[] = [
                'id'            => (int)$row['Id'],
                'first_name'    => $row['FirstName'] ?? '',
                'last_name'     => $row['LastName'] ?? '',
                'full_name'     => $row['FullName'] ?? '',
                'title'         => $row['Title'] ?? '',
                'seniority'     => $row['Seniority'] ?? '',
                'city'          => $row['City'] ?? '',
                'state'         => $row['State'] ?? '',
                'country'       => $row['Country'] ?? '',
                'linkedin_url'  => $row['LinkedinUrl'] ?? '',
                'email'         => $row['Email'] ?? '',
                'direct_phone'  => $row['DirectPhone'] ?? '',
                'business_name' => mb_convert_encoding($row['BusinessName'], 'UTF-8', 'UTF-8'),
                'business_id'   => $row['BusinessId'],
                'nzbn'          => $isGM ? null : $row['BusinessId'],
                'google_maps_id'=> $isGM ? $row['BusinessId'] : null,
                'data_source'   => $dataSource,
                'has_logo'      => (bool)$row['has_logo'],
            ];
        }
        $dataStmt->close();

        return ['total' => $total, 'contacts' => $contacts];
    }

    /**
     * Get sync status for a directory list.
     * Uses TimeLastPeopleSync on BusinessDirectoryListBusiness to track sync progress.
     */
    public function getSyncStatus($listId) {
        $stmt = $this->mysqli->prepare($this->tagSql("
            SELECT
                COUNT(*) AS total_businesses,
                SUM(CASE WHEN bdlb.DirectoryId IS NOT NULL AND bdlb.DirectoryId <> '' THEN 1 ELSE 0 END) AS synced_businesses,
                SUM(CASE WHEN bdlb.DirectoryId IS NOT NULL AND bdlb.DirectoryId <> '' AND bdlb.TimeLastPeopleSync IS NULL THEN 1 ELSE 0 END) AS unsynced_businesses
            FROM BusinessDirectoryListBusiness bdlb
            WHERE bdlb.BusinessDirectoryListId = ?
              AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
        "));
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        $stmt->bind_param("i", $listId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        // Total contacts
        $stmt2 = $this->mysqli->prepare($this->tagSql("
            SELECT COUNT(*) AS cnt
            FROM BusinessDirectoryListApolloPeople p
            JOIN BusinessDirectoryListBusiness bdlb ON p.BusinessDirectoryListBusinessId = bdlb.Id
            WHERE bdlb.BusinessDirectoryListId = ?
              AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
        "));
        if (!$stmt2) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        $stmt2->bind_param("i", $listId);
        $stmt2->execute();
        $totalContacts = (int)$stmt2->get_result()->fetch_assoc()['cnt'];
        $stmt2->close();

        return [
            'total_businesses'    => (int)$row['total_businesses'],
            'synced_businesses'   => (int)$row['synced_businesses'],
            'unsynced_businesses' => (int)$row['unsynced_businesses'],
            'total_contacts'      => $totalContacts,
        ];
    }

    /**
     * Get enrichment stats for a set of contacts (by IDs or by list+filters).
     * Parses RawApolloJson to determine email/phone availability.
     * Returns: [total, email_available, phone_available, contact_ids]
     */
    public function getEnrichmentStats($ids = [], $listId = null, $search = '', $filters = []) {
        $dataSource = $listId ? $this->getDataSource($listId) : 'Companies Office';
        $bizJoin    = $this->businessJoin($dataSource);
        $bizNameCol = $this->businessNameCol($dataSource);

        $where  = '';
        $params = [];
        $types  = '';

        if (!empty($ids)) {
            // Specific contact IDs
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $where = "p.Id IN ({$placeholders})";
            $types = str_repeat('i', count($ids));
            $params = $ids;
        } elseif ($listId) {
            // All matching current filter
            $where = "bdlb.BusinessDirectoryListId = ? AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)";
            $params = [$listId];
            $types  = 'i';

            if (!empty($search)) {
                $like = '%' . $search . '%';
                $where .= " AND (p.FirstName LIKE ? OR p.LastName LIKE ? OR p.Title LIKE ? OR {$bizNameCol} LIKE ? OR p.City LIKE ? OR p.Country LIKE ?)";
                $params = array_merge($params, [$like, $like, $like, $like, $like, $like]);
                $types .= 'ssssss';
            }

            $allowedColumns = [
                'business_name' => $bizNameCol,
                'first_name'    => 'p.FirstName',
                'last_name'     => 'p.LastName',
                'title'         => 'p.Title',
                'seniority'     => 'p.Seniority',
                'city'          => 'p.City',
            ];

            if (is_array($filters)) {
                foreach ($filters as $filter) {
                    $field  = $filter['field'] ?? '';
                    $values = $filter['values'] ?? [];

                    // Boolean filter: enriched
                    if ($field === 'enriched') {
                        $val = is_array($values) && !empty($values) ? $values[0] : 'yes';
                        $where .= $val === 'no' ? " AND p.TimeEnriched IS NULL" : " AND p.TimeEnriched IS NOT NULL";
                        continue;
                    }

                    // Numeric filter: people_count
                    if ($field === 'people_count' && is_array($values) && !empty($values)) {
                        $raw = $values[0];
                        if (preg_match('/^(>=|<=|=)(\d+)$/', $raw, $m)) {
                            $op  = $m[1];
                            $num = (int)$m[2];
                            $where .= " AND bdlb.Id IN (
                                SELECT pc_sub.BusinessDirectoryListBusinessId
                                FROM BusinessDirectoryListApolloPeople pc_sub
                                GROUP BY pc_sub.BusinessDirectoryListBusinessId
                                HAVING COUNT(*) {$op} ?
                            )";
                            $params[] = $num;
                            $types   .= 'i';
                        }
                        continue;
                    }

                    if (!isset($allowedColumns[$field]) || !is_array($values) || empty($values)) continue;

                    $col = $allowedColumns[$field];
                    $orParts = [];
                    foreach ($values as $val) {
                        $sqlVal = str_replace('*', '%', (string)$val);
                        if (strpos($sqlVal, '%') === false) {
                            $sqlVal = '%' . $sqlVal . '%';
                        }
                        $orParts[] = "{$col} LIKE ?";
                        $params[] = $sqlVal;
                        $types .= 's';
                    }
                    $where .= " AND (" . implode(' OR ', $orParts) . ")";
                }
            }
        } else {
            throw new Exception("Either ids or list_id is required");
        }

        // Stats query using JSON functions — check has_email and has_direct_phone from RawApolloJson
        $statsSql = "
            SELECT
                COUNT(*) as total,
                SUM(CASE WHEN p.TimeEnriched IS NOT NULL THEN 1 ELSE 0 END) as already_enriched,
                SUM(CASE WHEN JSON_EXTRACT(p.RawApolloJson, '$.has_email') = true THEN 1 ELSE 0 END) as email_available,
                SUM(CASE WHEN JSON_UNQUOTE(JSON_EXTRACT(p.RawApolloJson, '$.has_direct_phone')) NOT IN ('false', 'null', '')
                         AND JSON_EXTRACT(p.RawApolloJson, '$.has_direct_phone') IS NOT NULL
                         THEN 1 ELSE 0 END) as phone_available
            FROM BusinessDirectoryListApolloPeople p
            JOIN BusinessDirectoryListBusiness bdlb ON p.BusinessDirectoryListBusinessId = bdlb.Id
            {$bizJoin}
            WHERE {$where}
        ";

        $stmt = $this->mysqli->prepare($this->tagSql($statsSql));
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        if ($types) $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        // Get contact IDs, split by enrichment status
        $contactIds = [];
        $enrichedIds = [];

        $idsSql = "
            SELECT p.Id, p.TimeEnriched
            FROM BusinessDirectoryListApolloPeople p
            JOIN BusinessDirectoryListBusiness bdlb ON p.BusinessDirectoryListBusinessId = bdlb.Id
            {$bizJoin}
            WHERE {$where}
            ORDER BY p.Id ASC
        ";
        $idsStmt = $this->mysqli->prepare($this->tagSql($idsSql));
        if (!$idsStmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        if ($types) $idsStmt->bind_param($types, ...$params);
        $idsStmt->execute();
        $idsResult = $idsStmt->get_result();
        while ($idRow = $idsResult->fetch_assoc()) {
            $id = (int)$idRow['Id'];
            if ($idRow['TimeEnriched'] !== null) {
                $enrichedIds[] = $id;
            } else {
                $contactIds[] = $id;
            }
        }
        $idsStmt->close();

        return [
            'total'             => (int)$row['total'],
            'already_enriched'  => (int)$row['already_enriched'],
            'email_available'   => (int)$row['email_available'],
            'phone_available'   => (int)$row['phone_available'],
            'contact_ids'       => $contactIds,
            'enriched_ids'      => $enrichedIds,
        ];
    }

    /**
     * Fetch contacts for enrichment by their IDs.
     * Returns Id, ApolloPersonId, FirstName, LastName for each.
     */
    public function getContactsForEnrichment($ids) {
        if (empty($ids)) return [];

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $types = str_repeat('i', count($ids));

        $sql = "
            SELECT p.Id, p.ApolloPersonId, p.FirstName, p.LastName
            FROM BusinessDirectoryListApolloPeople p
            WHERE p.Id IN ({$placeholders})
        ";

        $stmt = $this->mysqli->prepare($this->tagSql($sql));
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        $stmt->bind_param($types, ...$ids);
        $stmt->execute();
        $result = $stmt->get_result();

        $contacts = [];
        while ($row = $result->fetch_assoc()) {
            $contacts[] = [
                'id'               => (int)$row['Id'],
                'apollo_person_id' => $row['ApolloPersonId'],
                'first_name'       => $row['FirstName'] ?? '',
                'last_name'        => $row['LastName'] ?? '',
            ];
        }
        $stmt->close();
        return $contacts;
    }

    /**
     * Update a contact with enriched data from Apollo.
     */
    public function updateEnrichedContact($contactId, $email, $directPhone, $emailStatus, $phoneStatus, $rawJson, $lastName = null, $city = null, $country = null) {
        $stmt = $this->mysqli->prepare("
            UPDATE BusinessDirectoryListApolloPeople
            SET Email = ?, DirectPhone = ?, EmailStatus = ?, PhoneStatus = ?,
                RawApolloJson = ?, TimeEnriched = NOW(),
                LastName = COALESCE(?, LastName),
                City = COALESCE(?, City),
                Country = COALESCE(?, Country)
            WHERE Id = ?
        ");
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        $stmt->bind_param("ssssssssi", $email, $directPhone, $emailStatus, $phoneStatus, $rawJson, $lastName, $city, $country, $contactId);
        if (!$stmt->execute()) {
            throw new Exception("Update failed: " . $stmt->error);
        }
        $stmt->close();
    }

    /**
     * Build WHERE clause + params from export request (shared by stats & data).
     */
    private function buildExportWhere($params, $bizNameCol = 'a.ENTITYNAME') {
        $ids     = isset($params['ids']) ? array_filter(array_map('intval', explode(',', $params['ids']))) : [];
        $listId  = isset($params['list_id']) ? (int)$params['list_id'] : 0;
        $search  = isset($params['search']) ? trim($params['search']) : '';
        $filters = isset($params['filters']) ? json_decode($params['filters'], true) : [];
        if (!is_array($filters)) $filters = [];

        if (!empty($ids)) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $where  = "p.Id IN ({$placeholders}) AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)";
            $bp     = $ids;
            $types  = str_repeat('i', count($ids));
        } elseif ($listId > 0) {
            $where  = "bdlb.BusinessDirectoryListId = ? AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)";
            $bp     = [$listId];
            $types  = 'i';
        } else {
            throw new Exception("Either ids or list_id is required");
        }

        if (!empty($search) && empty($ids)) {
            $like = '%' . $search . '%';
            $where .= " AND (p.FirstName LIKE ? OR p.LastName LIKE ? OR p.Title LIKE ? OR {$bizNameCol} LIKE ? OR p.City LIKE ? OR p.Country LIKE ?)";
            $bp = array_merge($bp, [$like, $like, $like, $like, $like, $like]);
            $types .= 'ssssss';
        }

        $allowedColumns = [
            'business_name' => $bizNameCol,
            'first_name'    => 'p.FirstName',
            'last_name'     => 'p.LastName',
            'title'         => 'p.Title',
            'seniority'     => 'p.Seniority',
            'city'          => 'p.City',
        ];

        foreach ($filters as $filter) {
            $field  = $filter['field'] ?? '';
            $values = $filter['values'] ?? [];

            if ($field === 'enriched') {
                $val = is_array($values) && !empty($values) ? $values[0] : 'yes';
                $where .= $val === 'no' ? " AND p.TimeEnriched IS NULL" : " AND p.TimeEnriched IS NOT NULL";
                continue;
            }

            // Numeric filter: people_count
            if ($field === 'people_count' && is_array($values) && !empty($values)) {
                $raw = $values[0];
                if (preg_match('/^(>=|<=|=)(\d+)$/', $raw, $m)) {
                    $op  = $m[1];
                    $num = (int)$m[2];
                    $where .= " AND bdlb.Id IN (
                        SELECT pc_sub.BusinessDirectoryListBusinessId
                        FROM BusinessDirectoryListApolloPeople pc_sub
                        GROUP BY pc_sub.BusinessDirectoryListBusinessId
                        HAVING COUNT(*) {$op} ?
                    )";
                    $bp[]  = $num;
                    $types .= 'i';
                }
                continue;
            }

            if (!isset($allowedColumns[$field]) || !is_array($values) || empty($values)) continue;
            $col = $allowedColumns[$field];
            $orParts = [];
            foreach ($values as $val) {
                $sqlVal = str_replace('*', '%', (string)$val);
                if (strpos($sqlVal, '%') === false) $sqlVal = '%' . $sqlVal . '%';
                $orParts[] = "{$col} LIKE ?";
                $bp[] = $sqlVal;
                $types .= 's';
            }
            $where .= " AND (" . implode(' OR ', $orParts) . ")";
        }

        return ['where' => $where, 'params' => $bp, 'types' => $types];
    }

    /**
     * Get export summary stats (contact count, unique businesses, enriched count).
     */
    public function getExportStats($requestParams) {
        $listId = isset($requestParams['list_id']) ? (int)$requestParams['list_id'] : 0;
        $dataSource = $listId ? $this->getDataSource($listId) : 'Companies Office';
        $bizJoin    = $this->businessJoin($dataSource);
        $bizNameCol = $this->businessNameCol($dataSource);
        $bizIdCol   = $dataSource === 'Google Maps' ? 'bdlb.GoogleMapsId' : 'bdlb.NZBN';
        $w = $this->buildExportWhere($requestParams, $bizNameCol);

        $sql = "
            SELECT
                COUNT(*) as total_contacts,
                COUNT(DISTINCT {$bizIdCol}) as unique_businesses,
                SUM(CASE WHEN p.TimeEnriched IS NOT NULL THEN 1 ELSE 0 END) as enriched_contacts
            FROM BusinessDirectoryListApolloPeople p
            JOIN BusinessDirectoryListBusiness bdlb ON p.BusinessDirectoryListBusinessId = bdlb.Id
            {$bizJoin}
            WHERE {$w['where']}
        ";

        $stmt = $this->mysqli->prepare($this->tagSql($sql));
        if (!$stmt) throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        if ($w['types']) $stmt->bind_param($w['types'], ...$w['params']);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return [
            'total_contacts'    => (int)$row['total_contacts'],
            'unique_businesses' => (int)$row['unique_businesses'],
            'enriched_contacts' => (int)$row['enriched_contacts'],
        ];
    }

    /**
     * Get full contact data for CSV export.
     */
    public function getExportData($requestParams) {
        $listId = isset($requestParams['list_id']) ? (int)$requestParams['list_id'] : 0;
        $dataSource = $listId ? $this->getDataSource($listId) : 'Companies Office';
        $bizJoin    = $this->businessJoin($dataSource);
        $bizNameCol = $this->businessNameCol($dataSource);
        $bizIdCol   = $dataSource === 'Google Maps' ? 'bdlb.GoogleMapsId' : 'bdlb.NZBN';
        $w = $this->buildExportWhere($requestParams, $bizNameCol);

        $sql = "
            SELECT
                {$bizNameCol} AS BusinessName,
                {$bizIdCol} AS BusinessId,
                p.FirstName,
                p.LastName,
                p.FullName,
                p.Title,
                p.Seniority,
                p.Departments,
                p.City,
                p.State,
                p.Country,
                p.Email,
                p.EmailStatus,
                p.DirectPhone,
                p.PhoneStatus,
                p.LinkedinUrl,
                p.TwitterUrl,
                p.FacebookUrl,
                p.GithubUrl,
                p.OrganizationName,
                p.TimeEnriched
            FROM BusinessDirectoryListApolloPeople p
            JOIN BusinessDirectoryListBusiness bdlb ON p.BusinessDirectoryListBusinessId = bdlb.Id
            {$bizJoin}
            WHERE {$w['where']}
            ORDER BY {$bizNameCol} ASC, p.LastName ASC, p.FirstName ASC
        ";

        $stmt = $this->mysqli->prepare($this->tagSql($sql));
        if (!$stmt) throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        if ($w['types']) $stmt->bind_param($w['types'], ...$w['params']);
        $stmt->execute();
        $result = $stmt->get_result();

        $contacts = [];
        while ($row = $result->fetch_assoc()) {
            // Decode departments JSON to readable string
            $depts = '';
            if (!empty($row['Departments'])) {
                $decoded = json_decode($row['Departments'], true);
                if (is_array($decoded)) $depts = implode(', ', $decoded);
                else $depts = $row['Departments'];
            }

            $contacts[] = [
                'business_name' => $row['BusinessName'] ?? '',
                'nzbn'          => $row['BusinessId'] ?? '',
                'first_name'    => $row['FirstName'] ?? '',
                'last_name'     => $row['LastName'] ?? '',
                'full_name'     => $row['FullName'] ?? '',
                'title'         => $row['Title'] ?? '',
                'seniority'     => $row['Seniority'] ?? '',
                'departments'   => $depts,
                'city'          => $row['City'] ?? '',
                'state'         => $row['State'] ?? '',
                'country'       => $row['Country'] ?? '',
                'email'         => $row['Email'] ?? '',
                'email_status'  => $row['EmailStatus'] ?? '',
                'direct_phone'  => $row['DirectPhone'] ?? '',
                'phone_status'  => $row['PhoneStatus'] ?? '',
                'linkedin_url'  => $row['LinkedinUrl'] ?? '',
                'twitter_url'   => $row['TwitterUrl'] ?? '',
                'facebook_url'  => $row['FacebookUrl'] ?? '',
                'github_url'    => $row['GithubUrl'] ?? '',
                'org_name'      => $row['OrganizationName'] ?? '',
                'enriched'      => $row['TimeEnriched'] ? 'Yes' : 'No',
            ];
        }
        $stmt->close();

        return $contacts;
    }

    /**
     * Find potential duplicate contacts within a directory list.
     * Groups contacts by similarity in BusinessName + FirstName + Title.
     */
    public function findDuplicates($listId, $search = '', $filters = []) {
        $dataSource = $this->getDataSource($listId);
        $bizJoin    = $this->businessJoin($dataSource);
        $bizNameCol = $this->businessNameCol($dataSource);
        $bizIdCol   = $dataSource === 'Google Maps' ? 'bdlb.GoogleMapsId' : 'bdlb.NZBN';

        $where  = "bdlb.BusinessDirectoryListId = ? AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)";
        $params = [$listId];
        $types  = 'i';

        if (!empty($search)) {
            $like = '%' . $search . '%';
            $where .= " AND (p.FirstName LIKE ? OR p.LastName LIKE ? OR p.Title LIKE ? OR {$bizNameCol} LIKE ? OR p.City LIKE ? OR p.Country LIKE ?)";
            $params = array_merge($params, [$like, $like, $like, $like, $like, $like]);
            $types .= 'ssssss';
        }

        $allowedColumns = [
            'business_name' => $bizNameCol,
            'first_name'    => 'p.FirstName',
            'last_name'     => 'p.LastName',
            'title'         => 'p.Title',
            'seniority'     => 'p.Seniority',
            'city'          => 'p.City',
        ];

        if (is_array($filters)) {
            foreach ($filters as $filter) {
                $field  = $filter['field'] ?? '';
                $values = $filter['values'] ?? [];

                if ($field === 'enriched') {
                    $val = is_array($values) && !empty($values) ? $values[0] : 'yes';
                    $where .= $val === 'no' ? " AND p.TimeEnriched IS NULL" : " AND p.TimeEnriched IS NOT NULL";
                    continue;
                }

                // Numeric filter: people_count
                if ($field === 'people_count' && is_array($values) && !empty($values)) {
                    $raw = $values[0];
                    if (preg_match('/^(>=|<=|=)(\d+)$/', $raw, $m)) {
                        $op  = $m[1];
                        $num = (int)$m[2];
                        $where .= " AND bdlb.Id IN (
                            SELECT pc_sub.BusinessDirectoryListBusinessId
                            FROM BusinessDirectoryListApolloPeople pc_sub
                            GROUP BY pc_sub.BusinessDirectoryListBusinessId
                            HAVING COUNT(*) {$op} ?
                        )";
                        $params[] = $num;
                        $types   .= 'i';
                    }
                    continue;
                }

                if (!isset($allowedColumns[$field]) || !is_array($values) || empty($values)) continue;
                $col = $allowedColumns[$field];
                $orParts = [];
                foreach ($values as $val) {
                    $sqlVal = str_replace('*', '%', (string)$val);
                    if (strpos($sqlVal, '%') === false) $sqlVal = '%' . $sqlVal . '%';
                    $orParts[] = "{$col} LIKE ?";
                    $params[] = $sqlVal;
                    $types .= 's';
                }
                $where .= " AND (" . implode(' OR ', $orParts) . ")";
            }
        }

        // Fetch all contacts matching filter
        $sql = "
            SELECT
                p.Id,
                p.FirstName,
                p.LastName,
                p.FullName,
                p.Title,
                p.Email,
                p.DirectPhone,
                p.City,
                p.LinkedinUrl,
                {$bizNameCol} AS BusinessName,
                {$bizIdCol} AS BusinessId
            FROM BusinessDirectoryListApolloPeople p
            JOIN BusinessDirectoryListBusiness bdlb ON p.BusinessDirectoryListBusinessId = bdlb.Id
            {$bizJoin}
            WHERE {$where}
            ORDER BY {$bizNameCol} ASC, p.FirstName ASC
        ";

        $stmt = $this->mysqli->prepare($this->tagSql($sql));
        if (!$stmt) throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        if ($types) $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();

        $contacts = [];
        while ($row = $result->fetch_assoc()) {
            $contacts[] = $row;
        }
        $stmt->close();

        // Group by normalized key: lowercase(business_name) + lowercase(first_name) + lowercase(title)
        $groups = [];
        foreach ($contacts as $c) {
            $biz   = mb_strtolower(trim($c['BusinessName'] ?? ''));
            $first = mb_strtolower(trim($c['FirstName'] ?? ''));
            $title = mb_strtolower(trim($c['Title'] ?? ''));
            $key   = $biz . '||' . $first . '||' . $title;
            $groups[$key][] = [
                'id'            => (int)$c['Id'],
                'first_name'    => $c['FirstName'] ?? '',
                'last_name'     => $c['LastName'] ?? '',
                'full_name'     => $c['FullName'] ?? '',
                'title'         => $c['Title'] ?? '',
                'email'         => $c['Email'] ?? '',
                'direct_phone'  => $c['DirectPhone'] ?? '',
                'city'          => $c['City'] ?? '',
                'linkedin_url'  => $c['LinkedinUrl'] ?? '',
                'business_name' => $c['BusinessName'] ?? '',
                'nzbn'          => $c['BusinessId'] ?? '',
            ];
        }

        // Only keep groups with 2+ contacts (actual duplicates)
        $duplicates = [];
        foreach ($groups as $key => $members) {
            if (count($members) >= 2) {
                $parts = explode('||', $key);
                $duplicates[] = [
                    'business_name' => $members[0]['business_name'],
                    'first_name'    => $members[0]['first_name'],
                    'title'         => $members[0]['title'],
                    'count'         => count($members),
                    'contacts'      => $members,
                ];
            }
        }

        // Sort by count descending
        usort($duplicates, function($a, $b) { return $b['count'] - $a['count']; });

        $totalDuplicateContacts = 0;
        foreach ($duplicates as $g) {
            $totalDuplicateContacts += $g['count'];
        }

        return [
            'total_contacts'    => count($contacts),
            'duplicate_groups'  => count($duplicates),
            'duplicate_contacts'=> $totalDuplicateContacts,
            'groups'            => $duplicates,
        ];
    }

    public function close() {
        if ($this->mysqli) {
            $this->mysqli->close();
        }
    }
}
