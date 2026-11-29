<?php
/**
 * Business Database Model
 * Handles all database operations for businesses
 */

require_once __DIR__ . '/PageSession.php';

class Business {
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
     * Get all businesses with geocoded coordinates
     * Queries the existing PBA Geocoding tables
     * @param int $limit Maximum number of results
     * @return array Array of business records
     */
    public function getAllGeocodedBusinesses($limit = 500) {
        // Query the actual existing tables from pba-geocoding
        $sql = "
            SELECT
                a.NZBN as id,
                a.ENTITYNAME as name,
                ST_Y(a.geocode) as lat,
                ST_X(a.geocode) as lng,
                w.Summary as description,
                w.Logo as logo_data
            FROM nzbn_registered_office_address a
            LEFT JOIN WebsiteDownload w ON a.NZBN = w.NZBN AND w.Type = 'Companies Office'
            WHERE a.geocode IS NOT NULL
            LIMIT ?
        ";

        $stmt = $this->mysqli->prepare($this->tagSql($sql));
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }

        $stmt->bind_param("i", $limit);
        if (!$stmt->execute()) {
            throw new Exception("Query execution failed: " . $stmt->error);
        }

        $result = $stmt->get_result();
        $businesses = [];

        while ($row = $result->fetch_assoc()) {
            // Process description (truncate if needed)
            $description = "";
            if (!empty($row['description'])) {
                $description = substr($row['description'], 0, 200);
                if (strlen($row['description']) > 200) {
                    $description .= "...";
                }
            }

            // Convert logo binary data to base64 if present
            $logo_url = "";
            if (!empty($row['logo_data'])) {
                $logo_url = "data:image/png;base64," . base64_encode($row['logo_data']);
            }

            $businesses[] = [
                'id'          => $row['id'],
                'name'        => mb_convert_encoding($row['name'], 'UTF-8', 'UTF-8'),
                'lat'         => (float)$row['lat'],
                'lon'         => (float)$row['lng'],
                'description' => mb_convert_encoding($description, 'UTF-8', 'UTF-8'),
                'logo_url'    => $logo_url,
            ];
        }

        $stmt->close();
        return $businesses;
    }

    /**
     * Get enriched business details
     * @param int $businessId Business ID
     * @return array|null Business record with enrichment data
     */
    public function getBusinessWithEnrichment($businessId) {
        $sql = "
            SELECT
                b.id,
                b.name,
                b.address,
                b.city,
                b.state,
                b.latitude,
                b.longitude,
                b.website_url,
                b.phone,
                b.email,
                e.website_description,
                e.logo_url,
                e.industry_category
            FROM businesses b
            LEFT JOIN business_enrichment e ON b.id = e.business_id
            WHERE b.id = ?
        ";

        $stmt = $this->mysqli->prepare($this->tagSql($sql));
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }

        $stmt->bind_param("i", $businessId);
        if (!$stmt->execute()) {
            throw new Exception("Query execution failed: " . $stmt->error);
        }

        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

        if (!$row) {
            return null;
        }

        return [
            'id'          => $row['id'],
            'name'        => mb_convert_encoding($row['name'], 'UTF-8', 'UTF-8'),
            'address'     => $row['address'],
            'city'        => $row['city'],
            'lat'         => (float)$row['latitude'],
            'lon'         => (float)$row['longitude'],
            'website'     => $row['website_url'],
            'phone'       => $row['phone'],
            'email'       => $row['email'],
            'description' => $row['website_description'],
            'logo_url'    => $row['logo_url'],
            'industry'    => $row['industry_category'],
        ];
    }

    /**
     * Get businesses within KML boundary
     * @param int $kmlId KML polygon ID
     * @return array Array of business records
     */
    public function getBusinessesInKMLBoundary($kmlId) {
        $sql = "
            SELECT
                b.id,
                b.name,
                b.latitude,
                b.longitude,
                e.website_description,
                e.logo_url
            FROM businesses b
            LEFT JOIN business_enrichment e ON b.id = e.business_id
            WHERE ST_CONTAINS(
                (SELECT geom FROM kml_polygons WHERE id = ?),
                POINT(b.latitude, b.longitude)
            )
            AND b.latitude IS NOT NULL
            AND b.longitude IS NOT NULL
        ";

        $stmt = $this->mysqli->prepare($this->tagSql($sql));
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }

        $stmt->bind_param("i", $kmlId);
        if (!$stmt->execute()) {
            throw new Exception("Query execution failed: " . $stmt->error);
        }

        $result = $stmt->get_result();
        $businesses = [];

        while ($row = $result->fetch_assoc()) {
            $businesses[] = [
                'id'          => $row['id'],
                'name'        => mb_convert_encoding($row['name'], 'UTF-8', 'UTF-8'),
                'lat'         => (float)$row['latitude'],
                'lon'         => (float)$row['longitude'],
                'description' => $row['website_description'],
                'logo_url'    => $row['logo_url'],
            ];
        }

        $stmt->close();
        return $businesses;
    }

    /**
     * Get paginated businesses with optional search and KML boundary filter.
     *
     * @param int         $page    Page number (1-based)
     * @param int         $perPage Rows per page
     * @param string      $search  Search term (matches NZBN, ENTITYNAME, ADDRESS1-4, POSTCODE)
     * @param string|null $wkt     WKT polygon string for spatial filtering
     * @return array ['total' => int, 'businesses' => array]
     */
    public function getPaginated($page, $perPage, $search = '', $wkt = null, $linkFilter = '', $mode = 'all', $detailIds = []) {
        $page    = max(1, (int)$page);
        $perPage = max(1, min(200, (int)$perPage));
        $offset  = ($page - 1) * $perPage;

        $where  = [];
        $params = [];
        $types  = '';
        if (!empty($search)) {
            $like = '%' . $search . '%';
            $where[] = "(
                a.ENTITYNAME LIKE ?
                OR CAST(a.NZBN AS CHAR) COLLATE utf8mb4_general_ci LIKE ?
                OR a.ADDRESS1 LIKE ?
                OR a.ADDRESS2 LIKE ?
                OR a.POSTCODE LIKE ?
                OR EXISTS (SELECT 1 FROM nzbn_director d WHERE d.NZBN = a.NZBN AND CONCAT(d.FIRSTNAME, ' ', d.LASTNAME) LIKE ?)
            )";
            $params = array_merge($params, [$like, $like, $like, $like, $like, $like]);
            $types .= 'ssssss';
        }

        if ($wkt !== null) {
            $where[] = "a.geocode IS NOT NULL
              AND ST_Contains(ST_GeomFromText(?), a.geocode)";
            $params[] = $wkt;
            $types .= 's';
        }

        if ($mode === 'details') {
            $where[] = 'a.NZBN IN (' . implode(',', array_fill(0, count($detailIds), '?')) . ')';
            $params = array_merge($params, $detailIds);
            $types .= str_repeat('s', count($detailIds));
        }
        // EXISTS avoids multiplying businesses with multiple matches.
        if ($linkFilter === 'linked') {
            $where[] = "EXISTS (SELECT 1 FROM business_matches bm WHERE bm.co_nzbn = a.NZBN)";
        } elseif ($linkFilter === 'unlinked') {
            $where[] = "NOT EXISTS (SELECT 1 FROM business_matches bm WHERE bm.co_nzbn = a.NZBN)";
        }

        $whereClause = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

        $total = null;
        if (!in_array($mode, ['rows', 'basic', 'details'], true)) {
            // Search and link filters use EXISTS so one business always counts once.
            $countSql = "SELECT COUNT(*) as total FROM nzbn_registered_office_address a $whereClause";
            $countStmt = $this->mysqli->prepare($this->tagSql($countSql));
            if (!$countStmt) {
                throw new Exception("Count prepare failed: " . $this->mysqli->error);
            }
            if (!empty($types)) {
                $countStmt->bind_param($types, ...$params);
            }
            if (!$countStmt->execute()) {
                throw new Exception("Count query failed: " . $countStmt->error);
            }
            $total = $countStmt->get_result()->fetch_assoc()['total'];
            $countStmt->close();

        }
        if ($mode === 'count') {
            return ['total' => (int)$total, 'businesses' => []];
        }
        $detailColumns = $mode === 'basic'
            ? 'NULL as directors, NULL as website, NULL as summary,
               NULL as social_media, NULL as business_images,
               0 as has_logo, NULL as download_filename,
               NULL as classification_code, NULL as classification,
               0 as is_linked, NULL as linked_gm_id'
            : "
(SELECT GROUP_CONCAT(
                    DISTINCT CONCAT(COALESCE(d.FIRSTNAME,''), '|', COALESCE(d.LASTNAME,''))
                    ORDER BY d.LASTNAME, d.FIRSTNAME SEPARATOR ';;'
                ) FROM nzbn_director d WHERE d.NZBN = a.NZBN) as directors,
                (SELECT w2.WEBSITE FROM nzbn_websites w2 WHERE w2.NZBN = a.NZBN LIMIT 1) as website,
                (SELECT sm.social_media FROM business_social_media sm WHERE sm.nzbn = a.NZBN LIMIT 1) as social_media,
                (SELECT wd5.BusinessImages FROM WebsiteDownload wd5
                    WHERE wd5.NZBN = a.NZBN AND wd5.Type = 'Companies Office'
                      AND wd5.Filename NOT IN ('','N/A','PENDING')
                      AND wd5.BusinessImages IS NOT NULL AND wd5.BusinessImages <> '[]'
                    ORDER BY wd5.DownloadTimestamp DESC, wd5.Filename DESC LIMIT 1) as business_images,
                (SELECT wd2.Summary FROM WebsiteDownload wd2 WHERE wd2.NZBN = a.NZBN AND wd2.Type = 'Companies Office' AND wd2.Summary IS NOT NULL AND wd2.Summary <> '' LIMIT 1) as summary,
                (SELECT CASE WHEN wd3.Logo IS NOT NULL AND LENGTH(wd3.Logo) > 0 THEN 1 ELSE 0 END FROM WebsiteDownload wd3 WHERE wd3.NZBN = a.NZBN AND wd3.Type = 'Companies Office' LIMIT 1) as has_logo,
                (SELECT wd4.Filename FROM WebsiteDownload wd4 WHERE wd4.NZBN = a.NZBN AND wd4.Type = 'Companies Office' LIMIT 1) as download_filename,
                (SELECT bic.CLASSIFICATIONCODE FROM nzbn_bic bic WHERE bic.NZBN = a.NZBN LIMIT 1) as classification_code,
                (SELECT bic.CLASSIFICATION FROM nzbn_bic bic WHERE bic.NZBN = a.NZBN LIMIT 1) as classification,
                EXISTS (SELECT 1 FROM business_matches bm WHERE bm.co_nzbn = a.NZBN) as is_linked,
                (SELECT bm.gm_id FROM business_matches bm WHERE bm.co_nzbn = a.NZBN LIMIT 1) as linked_gm_id
            ";
        // Materialize the page before resolving directors, industry and enrichment.
        $dataSql = "
            SELECT
                a.NZBN,
                a.ENTITYNAME,
                a.ADDRESS1,
                a.ADDRESS2,
                a.ADDRESS3,
                a.ADDRESS4,
                a.POSTCODE,
                a.COUNTRY,
                CASE WHEN a.geocode IS NOT NULL
                    THEN CONCAT(ST_Y(a.geocode), ',', ST_X(a.geocode))
                    ELSE NULL
                END as geocode,
                $detailColumns
            FROM (
                SELECT a.*
                FROM nzbn_registered_office_address a
                $whereClause
                ORDER BY a.ENTITYNAME ASC, a.NZBN ASC
                LIMIT ? OFFSET ?
            ) a
            ORDER BY a.ENTITYNAME ASC, a.NZBN ASC
        ";
        $dataTypes  = $types . 'ii';
        $dataParams = array_merge($params, [$perPage, $offset]);

        $dataStmt = $this->mysqli->prepare($this->tagSql($dataSql));
        if (!$dataStmt) {
            throw new Exception("Data prepare failed: " . $this->mysqli->error);
        }
        $dataStmt->bind_param($dataTypes, ...$dataParams);
        if (!$dataStmt->execute()) {
            throw new Exception("Data query failed: " . $dataStmt->error);
        }

        $result = $dataStmt->get_result();
        $businesses = [];

        while ($row = $result->fetch_assoc()) {
            $addrParts = array_filter([
                $row['ADDRESS1'], $row['ADDRESS2'],
                $row['ADDRESS3'], $row['ADDRESS4'],
            ]);
            $address = implode(', ', $addrParts);
            if (!empty($row['POSTCODE'])) {
                $address .= ' ' . $row['POSTCODE'];
            }

            // Parse directors from "FIRST|LAST;;FIRST|LAST" format
            $directors = [];
            if (!empty($row['directors'])) {
                foreach (explode(';;', $row['directors']) as $d) {
                    $parts = explode('|', $d);
                    $first = trim($parts[0] ?? '');
                    $last  = trim($parts[1] ?? '');
                    if ($first !== '' || $last !== '') {
                        $directors[] = [
                            'first' => mb_convert_encoding($first, 'UTF-8', 'UTF-8'),
                            'last'  => mb_convert_encoding($last, 'UTF-8', 'UTF-8'),
                        ];
                    }
                }
            }

            $summary = !empty($row['summary'])
                ? mb_convert_encoding(substr($row['summary'], 0, 500), 'UTF-8', 'UTF-8')
                : null;

            $businessImages = $row['business_images'] ? json_decode($row['business_images'], true, 512, JSON_THROW_ON_ERROR) : [];
            if (!is_array($businessImages)) {
                throw new UnexpectedValueException('Business images must contain a JSON array.');
            }

            $socialMedia = null;
            if ($row['social_media'] !== null && $row['social_media'] !== '') {
                $socialMedia = json_decode($row['social_media'], false, 512, JSON_THROW_ON_ERROR);
                if (!($socialMedia instanceof stdClass)) {
                    throw new UnexpectedValueException('Business social_media must contain a JSON object.');
                }
                $socialMedia = get_object_vars($socialMedia);
            }

            $businesses[] = [
                'nzbn'                => $row['NZBN'],
                'name'                => mb_convert_encoding($row['ENTITYNAME'] ?? '', 'UTF-8', 'UTF-8'),
                'address'             => mb_convert_encoding($address, 'UTF-8', 'UTF-8'),
                'postcode'            => $row['POSTCODE'],
                'geocode'             => $row['geocode'],
                'details_pending'     => $mode === 'basic',
                'directors'           => $directors,
                'website'             => $row['website'] ?? null,
                'social_media'        => $socialMedia,
                'business_images'     => $businessImages,
                'summary'             => $summary,
                'has_logo'            => (bool)($row['has_logo'] ?? false),
                'has_download'        => !empty($row['download_filename']),
                'classification_code' => $row['classification_code'] ?? null,
                'classification'      => !empty($row['classification'])
                    ? mb_convert_encoding($row['classification'], 'UTF-8', 'UTF-8')
                    : null,
                'is_linked'           => (bool)($row['is_linked'] ?? false),
                'linked_gm_id'        => $row['linked_gm_id'] ?? null,
            ];
        }

        $dataStmt->close();

        return [
            'total'      => $total === null ? null : (int)$total,
            'businesses' => $businesses,
        ];
    }

    /**
     * Find all businesses a director is associated with by first/last name.
     *
     * @param string $firstName
     * @param string $lastName
     * @return array
     */
    public function getBusinessesByDirector($firstName, $lastName) {
        $sql = "
            SELECT DISTINCT
                a.NZBN,
                a.ENTITYNAME,
                a.ADDRESS1,
                a.ADDRESS2,
                a.POSTCODE,
                CASE WHEN a.geocode IS NOT NULL
                    THEN CONCAT(ST_Y(a.geocode), ',', ST_X(a.geocode))
                    ELSE NULL
                END as geocode
            FROM nzbn_director d
            JOIN nzbn_registered_office_address a ON d.NZBN = a.NZBN
            WHERE d.FIRSTNAME = ?
              AND d.LASTNAME = ?
            ORDER BY a.ENTITYNAME ASC
            LIMIT 100
        ";

        $stmt = $this->mysqli->prepare($this->tagSql($sql));
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }

        $stmt->bind_param("ss", $firstName, $lastName);
        if (!$stmt->execute()) {
            throw new Exception("Query execution failed: " . $stmt->error);
        }

        $result = $stmt->get_result();
        $businesses = [];

        while ($row = $result->fetch_assoc()) {
            $addr = trim(($row['ADDRESS1'] ?? '') . ', ' . ($row['ADDRESS2'] ?? ''), ', ');
            if (!empty($row['POSTCODE'])) $addr .= ' ' . $row['POSTCODE'];

            $businesses[] = [
                'nzbn'    => $row['NZBN'],
                'name'    => mb_convert_encoding($row['ENTITYNAME'] ?? '', 'UTF-8', 'UTF-8'),
                'address' => mb_convert_encoding($addr, 'UTF-8', 'UTF-8'),
                'geocode' => $row['geocode'],
            ];
        }

        $stmt->close();
        return $businesses;
    }

    public function close() {
        if ($this->mysqli) {
            $this->mysqli->close();
        }
    }
}
