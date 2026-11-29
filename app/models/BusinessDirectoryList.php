<?php

require_once __DIR__ . '/PageSession.php';

class BusinessDirectoryList {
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
     * Fast list load — returns basic metadata, polygon, and logo only.
     * No expensive subqueries or spatial counts.
     */
    public function listAll() {
        $sql = "
            SELECT
                bdl.Id,
                bdl.Name,
                bdl.BusinessDirectoryId,
                bdl.MapId,
                bdl.DataSource,
                bdl.ApolloListId,
                bdl.TimeCreated,
                bdl.TimeLastSync,
                bd.Name AS DirectoryName,
                bd.Logo AS DirectoryLogo,
                m.name AS MapName,
                m.coordinates AS MapCoordinates
            FROM BusinessDirectoryList bdl
            JOIN BusinessDirectory bd ON bdl.BusinessDirectoryId = bd.Id
            JOIN maps m ON bdl.MapId = m.id
            ORDER BY bdl.TimeCreated DESC
        ";

        $result = $this->mysqli->query($this->tagSql($sql));
        if (!$result) {
            throw new Exception("Query failed: " . $this->mysqli->error);
        }

        require_once __DIR__ . '/Map.php';
        $mapModel = new Map($this->config);

        $lists = [];
        while ($row = $result->fetch_assoc()) {
            $polygon = [];
            try {
                $polygon = $mapModel->parseKmlCoordinates($row['MapCoordinates']);
            } catch (Exception $e) {
                // Skip invalid KML
            }

            $logoBase64 = '';
            if (!empty($row['DirectoryLogo'])) {
                $logoBase64 = 'data:image/png;base64,' . base64_encode($row['DirectoryLogo']);
            }

            $lists[] = [
                'id'                => (int)$row['Id'],
                'name'              => $row['Name'],
                'business_directory_id' => (int)$row['BusinessDirectoryId'],
                'map_id'            => (int)$row['MapId'],
                'data_source'       => $row['DataSource'],
                'apollo_label_id'   => $row['ApolloListId'],
                'time_created'      => $row['TimeCreated'],
                'time_last_sync'    => $row['TimeLastSync'],
                'directory_name'    => $row['DirectoryName'],
                'directory_logo'    => $logoBase64,
                'map_name'          => $row['MapName'],
                'polygon'           => $polygon,
            ];
        }

        $mapModel->close();
        return $lists;
    }

    /**
     * Get expensive stats for a single list: business count, synced count,
     * people count, no-people count, and candidate count (spatial query).
     */
    public function getListStats($id) {
        $sql = "
            SELECT
                (SELECT COUNT(*) FROM BusinessDirectoryListBusiness bdlb
                 WHERE bdlb.BusinessDirectoryListId = ? AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)) AS BusinessCount,
                (SELECT COUNT(*) FROM BusinessDirectoryListBusiness bdlb
                 WHERE bdlb.BusinessDirectoryListId = ? AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                   AND bdlb.DirectoryId IS NOT NULL AND bdlb.DirectoryId <> '') AS SyncedCount,
                (SELECT COUNT(*) FROM BusinessDirectoryListApolloPeople bdlap
                 JOIN BusinessDirectoryListBusiness bdlb2 ON bdlap.BusinessDirectoryListBusinessId = bdlb2.Id
                 WHERE bdlb2.BusinessDirectoryListId = ? AND (bdlb2.Deleted = 0 OR bdlb2.Deleted IS NULL)) AS PeopleCount,
                (SELECT COUNT(*) FROM BusinessDirectoryListBusiness bdlb3
                 WHERE bdlb3.BusinessDirectoryListId = ? AND (bdlb3.Deleted = 0 OR bdlb3.Deleted IS NULL)
                   AND bdlb3.DirectoryId IS NOT NULL AND bdlb3.DirectoryId <> ''
                   AND bdlb3.TimeLastPeopleSync IS NOT NULL
                   AND NOT EXISTS (
                       SELECT 1 FROM BusinessDirectoryListApolloPeople bdlap2
                       WHERE bdlap2.BusinessDirectoryListBusinessId = bdlb3.Id
                   )) AS NoPeopleCount
        ";

        $stmt = $this->mysqli->prepare($this->tagSql($sql));
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        $stmt->bind_param("iiii", $id, $id, $id, $id);
        if (!$stmt->execute()) {
            throw new Exception("Query failed: " . $stmt->error);
        }
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        // No-people-with-website count
        $noPeopleWithWebsite = 0;
        try {
            $meta = $this->getListMeta($id);
            if ($meta['data_source'] === 'Google Maps') {
                $nwSql = "
                    SELECT COUNT(*) as cnt
                    FROM BusinessDirectoryListBusiness bdlb
                    JOIN google_maps_entities g ON g.id = bdlb.GoogleMapsId COLLATE utf8mb4_unicode_ci
                    WHERE bdlb.BusinessDirectoryListId = ?
                      AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                      AND bdlb.DirectoryId IS NOT NULL AND bdlb.DirectoryId <> ''
                      AND bdlb.TimeLastPeopleSync IS NOT NULL
                      AND NOT EXISTS (
                          SELECT 1 FROM BusinessDirectoryListApolloPeople bdlap
                          WHERE bdlap.BusinessDirectoryListBusinessId = bdlb.Id
                      )
                      AND g.website IS NOT NULL AND g.website <> ''
                ";
            } else {
                $nwSql = "
                    SELECT COUNT(*) as cnt
                    FROM BusinessDirectoryListBusiness bdlb
                    LEFT JOIN nzbn_websites w ON w.NZBN = CAST(bdlb.NZBN AS UNSIGNED)
                    WHERE bdlb.BusinessDirectoryListId = ?
                      AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                      AND bdlb.DirectoryId IS NOT NULL AND bdlb.DirectoryId <> ''
                      AND bdlb.TimeLastPeopleSync IS NOT NULL
                      AND NOT EXISTS (
                          SELECT 1 FROM BusinessDirectoryListApolloPeople bdlap
                          WHERE bdlap.BusinessDirectoryListBusinessId = bdlb.Id
                      )
                      AND w.WEBSITE IS NOT NULL
                ";
            }
            $nwStmt = $this->mysqli->prepare($this->tagSql($nwSql));
            if ($nwStmt) {
                $nwStmt->bind_param("i", $id);
                if ($nwStmt->execute()) {
                    $noPeopleWithWebsite = (int)$nwStmt->get_result()->fetch_assoc()['cnt'];
                }
                $nwStmt->close();
            }
        } catch (Exception $e) {
            // Skip on error
        }

        // Website extraction stats
        $websitesDownloaded = 0;
        $websitesParsed = 0;
        $parsedWithEmail = 0;
        $parsedWithPhone = 0;
        try {
            if (!isset($meta)) $meta = $this->getListMeta($id);
            if ($meta['data_source'] === 'Google Maps') {
                $weSql = "
                    SELECT
                        (SELECT COUNT(*)
                         FROM BusinessDirectoryListBusiness bdlb
                         JOIN WebsiteDownload wd ON wd.GoogleMapsEntitiesId = CONVERT(bdlb.GoogleMapsId USING utf8mb3) COLLATE utf8mb3_bin
                            AND wd.Type = 'Google Maps' AND wd.Filename IS NOT NULL AND wd.Filename <> 'N/A'
                         WHERE bdlb.BusinessDirectoryListId = ? AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                        ) AS dl_count,
                        (SELECT COUNT(DISTINCT bac.gm_id)
                         FROM BusinessAdditionalContacts bac
                         JOIN BusinessDirectoryListBusiness bdlb2 ON bac.gm_id = bdlb2.GoogleMapsId COLLATE utf8mb4_unicode_ci
                         WHERE bdlb2.BusinessDirectoryListId = ? AND (bdlb2.Deleted = 0 OR bdlb2.Deleted IS NULL)
                        ) AS parsed_count,
                        (SELECT COUNT(DISTINCT bac2.gm_id)
                         FROM BusinessAdditionalContacts bac2
                         JOIN BusinessDirectoryListBusiness bdlb3 ON bac2.gm_id = bdlb3.GoogleMapsId COLLATE utf8mb4_unicode_ci
                         WHERE bdlb3.BusinessDirectoryListId = ? AND (bdlb3.Deleted = 0 OR bdlb3.Deleted IS NULL)
                           AND bac2.Type = 'email' AND bac2.value <> ''
                        ) AS email_count,
                        (SELECT COUNT(DISTINCT bac3.gm_id)
                         FROM BusinessAdditionalContacts bac3
                         JOIN BusinessDirectoryListBusiness bdlb4 ON bac3.gm_id = bdlb4.GoogleMapsId COLLATE utf8mb4_unicode_ci
                         WHERE bdlb4.BusinessDirectoryListId = ? AND (bdlb4.Deleted = 0 OR bdlb4.Deleted IS NULL)
                           AND bac3.Type = 'phone' AND bac3.value <> ''
                        ) AS phone_count
                ";
            } else {
                $weSql = "
                    SELECT
                        (SELECT COUNT(*)
                         FROM BusinessDirectoryListBusiness bdlb
                         JOIN WebsiteDownload wd ON wd.NZBN = CAST(bdlb.NZBN AS CHAR)
                            AND wd.Type = 'Companies Office' AND wd.Filename IS NOT NULL AND wd.Filename <> 'N/A'
                         WHERE bdlb.BusinessDirectoryListId = ? AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                        ) AS dl_count,
                        (SELECT COUNT(DISTINCT bac.co_nzbn)
                         FROM BusinessAdditionalContacts bac
                         JOIN BusinessDirectoryListBusiness bdlb2 ON bac.co_nzbn = CAST(bdlb2.NZBN AS UNSIGNED)
                         WHERE bdlb2.BusinessDirectoryListId = ? AND (bdlb2.Deleted = 0 OR bdlb2.Deleted IS NULL)
                        ) AS parsed_count,
                        (SELECT COUNT(DISTINCT bac2.co_nzbn)
                         FROM BusinessAdditionalContacts bac2
                         JOIN BusinessDirectoryListBusiness bdlb3 ON bac2.co_nzbn = CAST(bdlb3.NZBN AS UNSIGNED)
                         WHERE bdlb3.BusinessDirectoryListId = ? AND (bdlb3.Deleted = 0 OR bdlb3.Deleted IS NULL)
                           AND bac2.Type = 'email' AND bac2.value <> ''
                        ) AS email_count,
                        (SELECT COUNT(DISTINCT bac3.co_nzbn)
                         FROM BusinessAdditionalContacts bac3
                         JOIN BusinessDirectoryListBusiness bdlb4 ON bac3.co_nzbn = CAST(bdlb4.NZBN AS UNSIGNED)
                         WHERE bdlb4.BusinessDirectoryListId = ? AND (bdlb4.Deleted = 0 OR bdlb4.Deleted IS NULL)
                           AND bac3.Type = 'phone' AND bac3.value <> ''
                        ) AS phone_count
                ";
            }
            $weStmt = $this->mysqli->prepare($this->tagSql($weSql));
            if ($weStmt) {
                $weStmt->bind_param("iiii", $id, $id, $id, $id);
                if ($weStmt->execute()) {
                    $weRow = $weStmt->get_result()->fetch_assoc();
                    $websitesDownloaded = (int)($weRow['dl_count'] ?? 0);
                    $websitesParsed = (int)($weRow['parsed_count'] ?? 0);
                    $parsedWithEmail = (int)($weRow['email_count'] ?? 0);
                    $parsedWithPhone = (int)($weRow['phone_count'] ?? 0);
                }
                $weStmt->close();
            }
        } catch (Exception $e) {
            // Skip on error
        }

        // Candidate count via spatial query
        $candidateCount = 0;
        try {
            if (!isset($meta)) $meta = $this->getListMeta($id);
            $wkt = $this->buildWktForList($id);

            if ($meta['data_source'] === 'Google Maps') {
                $countSql = "
                    SELECT COUNT(*) as cnt
                    FROM google_maps_entities g
                    WHERE g.geocode IS NOT NULL
                      AND ST_Contains(ST_GeomFromText(?), g.geocode)
                ";
            } else {
                $countSql = "
                    SELECT COUNT(*) as cnt
                    FROM nzbn_registered_office_address a
                    WHERE a.geocode IS NOT NULL
                      AND ST_Contains(ST_GeomFromText(?), a.geocode)
                ";
            }
            $cstmt = $this->mysqli->prepare($this->tagSql($countSql));
            if ($cstmt) {
                $cstmt->bind_param("s", $wkt);
                if ($cstmt->execute()) {
                    $candidateCount = (int)$cstmt->get_result()->fetch_assoc()['cnt'];
                }
                $cstmt->close();
            }
        } catch (Exception $e) {
            // Skip on error
        }

        return [
            'business_count'              => (int)$row['BusinessCount'],
            'synced_count'                => (int)$row['SyncedCount'],
            'people_count'                => (int)$row['PeopleCount'],
            'no_people_count'             => (int)$row['NoPeopleCount'],
            'no_people_with_website_count' => $noPeopleWithWebsite,
            'websites_downloaded'         => $websitesDownloaded,
            'websites_parsed'             => $websitesParsed,
            'parsed_with_email'           => $parsedWithEmail,
            'parsed_with_phone'           => $parsedWithPhone,
            'candidate_count'             => $candidateCount,
        ];
    }

    public function create($name, $businessDirectoryId, $mapId, $dataSource = 'Companies Office') {
        $stmt = $this->mysqli->prepare(
            "INSERT INTO BusinessDirectoryList (Name, BusinessDirectoryId, MapId, DataSource, TimeCreated, TimeLastSync) VALUES (?, ?, ?, ?, NOW(), NOW())"
        );
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }

        $stmt->bind_param("siis", $name, $businessDirectoryId, $mapId, $dataSource);
        if (!$stmt->execute()) {
            throw new Exception("Insert failed: " . $stmt->error);
        }

        $id = (int)$stmt->insert_id;
        $stmt->close();
        return $id;
    }

    public function rename($id, $name) {
        $stmt = $this->mysqli->prepare("UPDATE BusinessDirectoryList SET Name = ? WHERE Id = ?");
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        $stmt->bind_param("si", $name, $id);
        if (!$stmt->execute()) {
            throw new Exception("Update failed: " . $stmt->error);
        }
        $stmt->close();
    }

    public function delete($id) {
        $this->mysqli->begin_transaction();
        try {
            $stmt1 = $this->mysqli->prepare("DELETE FROM BusinessDirectoryListBusiness WHERE BusinessDirectoryListId = ?");
            $stmt1->bind_param("i", $id);
            $stmt1->execute();
            $stmt1->close();

            $stmt2 = $this->mysqli->prepare("DELETE FROM BusinessDirectoryList WHERE Id = ?");
            $stmt2->bind_param("i", $id);
            $stmt2->execute();
            if ($stmt2->affected_rows === 0) {
                $stmt2->close();
                throw new Exception("List not found");
            }
            $stmt2->close();

            $this->mysqli->commit();
        } catch (Exception $e) {
            $this->mysqli->rollback();
            throw $e;
        }
    }

    public function getDirectories() {
        $sql = "SELECT Id, Name FROM BusinessDirectory ORDER BY Name ASC";
        $result = $this->mysqli->query($this->tagSql($sql));
        if (!$result) {
            throw new Exception("Query failed: " . $this->mysqli->error);
        }

        $dirs = [];
        while ($row = $result->fetch_assoc()) {
            $dirs[] = [
                'id'   => (int)$row['Id'],
                'name' => $row['Name'],
            ];
        }
        return $dirs;
    }

    public function getCandidateCount($id) {
        $meta = $this->getListMeta($id);
        $wkt = $this->buildWktForList($id);

        if ($meta['data_source'] === 'Google Maps') {
            $sql = "
                SELECT COUNT(*) as cnt
                FROM google_maps_entities g
                LEFT JOIN BusinessDirectoryListBusiness bdlb
                    ON bdlb.GoogleMapsId = g.id COLLATE utf8mb4_unicode_ci
                    AND bdlb.BusinessDirectoryListId = ?
                    AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                WHERE g.geocode IS NOT NULL
                  AND ST_Contains(ST_GeomFromText(?), g.geocode)
                  AND bdlb.Id IS NULL
            ";
        } else {
            $sql = "
                SELECT COUNT(*) as cnt
                FROM nzbn_registered_office_address a
                LEFT JOIN BusinessDirectoryListBusiness bdlb
                    ON bdlb.NZBN = CAST(a.NZBN AS CHAR) COLLATE utf8mb4_unicode_ci
                    AND bdlb.BusinessDirectoryListId = ?
                    AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                WHERE a.geocode IS NOT NULL
                  AND ST_Contains(ST_GeomFromText(?), a.geocode)
                  AND bdlb.Id IS NULL
            ";
        }

        $stmt = $this->mysqli->prepare($this->tagSql($sql));
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }

        $stmt->bind_param("is", $id, $wkt);
        if (!$stmt->execute()) {
            throw new Exception("Query failed: " . $stmt->error);
        }

        $count = (int)$stmt->get_result()->fetch_assoc()['cnt'];
        $stmt->close();
        return $count;
    }

    public function addNextBusiness($id, $batchSize = 1) {
        $batchSize = max(1, min(500, (int)$batchSize));
        $meta = $this->getListMeta($id);
        $wkt = $this->buildWktForList($id);
        $isGM = $meta['data_source'] === 'Google Maps';

        if ($isGM) {
            $sql = "
                SELECT g.id AS gm_id, g.name AS gm_name, ST_Y(g.geocode) as lat, ST_X(g.geocode) as lng
                FROM google_maps_entities g
                LEFT JOIN BusinessDirectoryListBusiness bdlb
                    ON bdlb.GoogleMapsId = g.id COLLATE utf8mb4_unicode_ci
                    AND bdlb.BusinessDirectoryListId = ?
                    AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                WHERE g.geocode IS NOT NULL
                  AND ST_Contains(ST_GeomFromText(?), g.geocode)
                  AND bdlb.Id IS NULL
                LIMIT ?
            ";
        } else {
            $sql = "
                SELECT a.NZBN, a.ENTITYNAME, ST_Y(a.geocode) as lat, ST_X(a.geocode) as lng
                FROM nzbn_registered_office_address a
                LEFT JOIN BusinessDirectoryListBusiness bdlb
                    ON bdlb.NZBN = CAST(a.NZBN AS CHAR) COLLATE utf8mb4_unicode_ci
                    AND bdlb.BusinessDirectoryListId = ?
                    AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                WHERE a.geocode IS NOT NULL
                  AND ST_Contains(ST_GeomFromText(?), a.geocode)
                  AND bdlb.Id IS NULL
                LIMIT ?
            ";
        }

        $stmt = $this->mysqli->prepare($this->tagSql($sql));
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }

        $stmt->bind_param("isi", $id, $wkt, $batchSize);
        if (!$stmt->execute()) {
            throw new Exception("Query failed: " . $stmt->error);
        }

        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        if (empty($rows)) {
            $this->updateLastSync($id);
            return ['complete' => true, 'businesses' => []];
        }

        // Batch insert
        if ($isGM) {
            $placeholders = implode(',', array_fill(0, count($rows), '(?, ?, NOW(), NOW(), 0)'));
            $insertSql = "INSERT INTO BusinessDirectoryListBusiness (BusinessDirectoryListId, GoogleMapsId, TimeInserted, TimeUpdated, Deleted) VALUES " . $placeholders;
        } else {
            $placeholders = implode(',', array_fill(0, count($rows), '(?, ?, NOW(), NOW(), 0)'));
            $insertSql = "INSERT INTO BusinessDirectoryListBusiness (BusinessDirectoryListId, NZBN, TimeInserted, TimeUpdated, Deleted) VALUES " . $placeholders;
        }
        $insertStmt = $this->mysqli->prepare($insertSql);
        if (!$insertStmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }

        $types = '';
        $values = [];
        foreach ($rows as $row) {
            $types .= 'is';
            $values[] = $id;
            $values[] = $isGM ? $row['gm_id'] : (string)$row['NZBN'];
        }
        $insertStmt->bind_param($types, ...$values);
        if (!$insertStmt->execute()) {
            throw new Exception("Insert failed: " . $insertStmt->error);
        }
        $insertStmt->close();

        $businesses = [];
        foreach ($rows as $row) {
            if ($isGM) {
                $businesses[] = [
                    'google_maps_id' => $row['gm_id'],
                    'business_name'  => mb_convert_encoding($row['gm_name'], 'UTF-8', 'UTF-8'),
                    'lat'            => $row['lat'] !== null ? (float)$row['lat'] : null,
                    'lon'            => $row['lng'] !== null ? (float)$row['lng'] : null,
                ];
            } else {
                $businesses[] = [
                    'nzbn'          => (string)$row['NZBN'],
                    'business_name' => mb_convert_encoding($row['ENTITYNAME'], 'UTF-8', 'UTF-8'),
                    'lat'           => $row['lat'] !== null ? (float)$row['lat'] : null,
                    'lon'           => $row['lng'] !== null ? (float)$row['lng'] : null,
                ];
            }
        }

        return [
            'complete'   => false,
            'businesses' => $businesses,
        ];
    }

    public function getOutOfBoundaryCount($id) {
        $meta = $this->getListMeta($id);
        $wkt = $this->buildWktForList($id);

        if ($meta['data_source'] === 'Google Maps') {
            $sql = "
                SELECT COUNT(*) as cnt
                FROM BusinessDirectoryListBusiness bdlb
                JOIN google_maps_entities g ON bdlb.GoogleMapsId = g.id COLLATE utf8mb4_unicode_ci
                WHERE bdlb.BusinessDirectoryListId = ?
                  AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                  AND (
                      g.geocode IS NULL
                      OR NOT ST_Contains(ST_GeomFromText(?), g.geocode)
                  )
            ";
        } else {
            $sql = "
                SELECT COUNT(*) as cnt
                FROM BusinessDirectoryListBusiness bdlb
                JOIN nzbn_registered_office_address a ON bdlb.NZBN = CAST(a.NZBN AS CHAR) COLLATE utf8mb4_unicode_ci
                WHERE bdlb.BusinessDirectoryListId = ?
                  AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                  AND (
                      a.geocode IS NULL
                      OR a.geocode_failed = 1
                      OR NOT ST_Contains(ST_GeomFromText(?), a.geocode)
                  )
            ";
        }

        $stmt = $this->mysqli->prepare($this->tagSql($sql));
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }

        $stmt->bind_param("is", $id, $wkt);
        if (!$stmt->execute()) {
            throw new Exception("Query failed: " . $stmt->error);
        }

        $count = (int)$stmt->get_result()->fetch_assoc()['cnt'];
        $stmt->close();
        return $count;
    }

    public function removeNextOutOfBoundary($id) {
        $meta = $this->getListMeta($id);
        $wkt = $this->buildWktForList($id);
        $isGM = $meta['data_source'] === 'Google Maps';

        if ($isGM) {
            $sql = "
                SELECT bdlb.Id, bdlb.GoogleMapsId, g.name AS gm_name
                FROM BusinessDirectoryListBusiness bdlb
                JOIN google_maps_entities g ON bdlb.GoogleMapsId = g.id COLLATE utf8mb4_unicode_ci
                WHERE bdlb.BusinessDirectoryListId = ?
                  AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                  AND (
                      g.geocode IS NULL
                      OR NOT ST_Contains(ST_GeomFromText(?), g.geocode)
                  )
                LIMIT 1
            ";
        } else {
            $sql = "
                SELECT bdlb.Id, bdlb.NZBN, a.ENTITYNAME
                FROM BusinessDirectoryListBusiness bdlb
                JOIN nzbn_registered_office_address a ON bdlb.NZBN = CAST(a.NZBN AS CHAR) COLLATE utf8mb4_unicode_ci
                WHERE bdlb.BusinessDirectoryListId = ?
                  AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
                  AND (
                      a.geocode IS NULL
                      OR a.geocode_failed = 1
                      OR NOT ST_Contains(ST_GeomFromText(?), a.geocode)
                  )
                LIMIT 1
            ";
        }

        $stmt = $this->mysqli->prepare($this->tagSql($sql));
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }

        $stmt->bind_param("is", $id, $wkt);
        if (!$stmt->execute()) {
            throw new Exception("Query failed: " . $stmt->error);
        }

        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) {
            $this->updateLastSync($id);
            return ['complete' => true];
        }

        // Soft-delete
        $updateStmt = $this->mysqli->prepare(
            "UPDATE BusinessDirectoryListBusiness SET Deleted = 1, TimeUpdated = NOW() WHERE Id = ?"
        );
        $updateStmt->bind_param("i", $row['Id']);
        if (!$updateStmt->execute()) {
            throw new Exception("Update failed: " . $updateStmt->error);
        }
        $updateStmt->close();

        if ($isGM) {
            return [
                'complete'       => false,
                'google_maps_id' => $row['GoogleMapsId'],
                'business_name'  => mb_convert_encoding($row['gm_name'], 'UTF-8', 'UTF-8'),
            ];
        }

        return [
            'complete'      => false,
            'nzbn'          => $row['NZBN'],
            'business_name' => mb_convert_encoding($row['ENTITYNAME'], 'UTF-8', 'UTF-8'),
        ];
    }

    /**
     * Get the DataSource and MapId for a given list.
     * Returns ['data_source' => string, 'map_id' => int].
     */
    private function getListMeta($listId) {
        $stmt = $this->mysqli->prepare($this->tagSql("SELECT MapId, DataSource FROM BusinessDirectoryList WHERE Id = ?"));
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

        return [
            'data_source' => $row['DataSource'] ?? 'Companies Office',
            'map_id'      => (int)$row['MapId'],
        ];
    }

    private function buildWktForList($listId) {
        $meta = $this->getListMeta($listId);

        $mapStmt = $this->mysqli->prepare($this->tagSql("SELECT coordinates FROM maps WHERE id = ?"));
        if (!$mapStmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        $mapStmt->bind_param("i", $meta['map_id']);
        $mapStmt->execute();
        $mapRow = $mapStmt->get_result()->fetch_assoc();
        $mapStmt->close();

        if (!$mapRow) {
            throw new Exception("Map not found");
        }

        require_once __DIR__ . '/Map.php';
        $mapModel = new Map($this->config);
        $coords = $mapModel->parseKmlCoordinates($mapRow['coordinates']);
        $mapModel->close();

        return $this->buildWktFromCoords($coords);
    }

    private function buildWktFromCoords($coords) {
        if (count($coords) < 3) {
            throw new Exception("Polygon must have at least 3 coordinate points");
        }

        // Ensure polygon is closed
        $first = $coords[0];
        $last  = $coords[count($coords) - 1];
        if ($first[0] !== $last[0] || $first[1] !== $last[1]) {
            $coords[] = $first;
        }

        $wktPoints = [];
        foreach ($coords as $c) {
            $wktPoints[] = $c[1] . ' ' . $c[0]; // lng lat order for WKT
        }
        return 'POLYGON((' . implode(',', $wktPoints) . '))';
    }

    private function updateLastSync($id) {
        $stmt = $this->mysqli->prepare("UPDATE BusinessDirectoryList SET TimeLastSync = NOW() WHERE Id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
        }
    }

    public function close() {
        if ($this->mysqli) {
            $this->mysqli->close();
        }
    }
}
