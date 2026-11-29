<?php
/**
 * Map Database Model
 * Handles database operations for the maps table (KML overlays)
 */

require_once __DIR__ . '/PageSession.php';

class Map {
    private $mysqli;

    public function __construct($config) {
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

    /** Scalar lookups keep archive versions from multiplying map locations. */
    private function popupColumns($sourceId, $type, $column) {
        $match = "w.$column = $sourceId AND w.Type = '$type'";
        $order = 'ORDER BY w.DownloadTimestamp DESC, w.Filename DESC LIMIT 1';
        return "(SELECT w.Summary FROM WebsiteDownload w WHERE $match AND TRIM(COALESCE(w.Summary,'')) NOT IN ('','N/A') $order) AS description,
            (SELECT w.Logo FROM WebsiteDownload w WHERE $match AND OCTET_LENGTH(w.Logo)>0 $order) AS logo_data,
            (SELECT JSON_OBJECT('filename',w.Filename,'timestamp',w.DownloadTimestamp)
             FROM WebsiteDownload w WHERE $match AND w.Filename NOT IN ('','N/A','PENDING')
             AND OCTET_LENGTH(w.Favicon)>0 $order) AS favicon_media,
            (SELECT JSON_OBJECT('filename',w.Filename,'timestamp',w.DownloadTimestamp,'images',w.BusinessImages)
             FROM WebsiteDownload w WHERE $match AND w.Filename NOT IN ('','N/A','PENDING')
             AND w.BusinessImages IS NOT NULL AND w.BusinessImages <> '[]' $order) AS image_media";
    }

    private function popupMedia($row, $id, $type) {
        $favicon = json_decode($row['favicon_media'] ?? '', true) ?: [];
        $media = json_decode($row['image_media'] ?? '', true) ?: [];
        $result = ['favicon_url' => '', 'images' => []];
        $params = ['type'=>$type, 'id'=>(string)$id];
        if (!empty($favicon['filename'])) {
            $result['favicon_url'] = 'api/enrichment/media?' . http_build_query($params + ['kind'=>'favicon', 'filename'=>$favicon['filename'], 'download_timestamp'=>$favicon['timestamp'] ?? '']);
        }
        if (empty($media['filename'])) return $result;
        $params += ['filename'=>$media['filename'], 'download_timestamp'=>$media['timestamp'] ?? ''];
        $images = is_array($media['images'] ?? null) ? $media['images'] : json_decode($media['images'] ?? '[]', true);
        foreach (is_array($images) ? $images : [] as $index=>$image) {
            if (!is_array($image) || empty($image['path']) || !is_int($index) || $index > 20) continue;
            $result['images'][] = [
                'url'=>'api/enrichment/media?' . http_build_query($params + ['kind'=>'image', 'index'=>$index]),
                'alt'=>(string)($image['alt'] ?? 'Business photo'),
            ];
        }
        return $result;
    }

    /**
     * Get all available maps (id and name only)
     * @return array
     */
    public function listAll() {
        $sql = "SELECT id, name FROM maps ORDER BY name ASC";
        $result = $this->mysqli->query($this->tagSql($sql));

        if (!$result) {
            throw new Exception("Query failed: " . $this->mysqli->error);
        }

        $maps = [];
        while ($row = $result->fetch_assoc()) {
            $maps[] = [
                'id'   => (int)$row['id'],
                'name' => $row['name'],
            ];
        }

        return $maps;
    }

    /**
     * Get a single map with its raw KML
     * @param int $id
     * @return array|null
     */
    public function getById($id) {
        $stmt = $this->mysqli->prepare($this->tagSql("SELECT id, name, coordinates FROM maps WHERE id = ?"));
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }

        $stmt->bind_param("i", $id);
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
            'id'          => (int)$row['id'],
            'name'        => $row['name'],
            'coordinates' => $row['coordinates'],
        ];
    }

    /**
     * Parse KML XML and extract polygon coordinate pairs as [[lat, lng], ...]
     * Normalizes longitudes to the standard -180..180 range.
     *
     * @param string $kml Raw KML XML string
     * @return array Array of [lat, lng] pairs
     */
    public function parseKmlCoordinates($kml) {
        $polygons = $this->parseKmlPolygons($kml);
        return $polygons[0][0] ?? [];
    }

    /** Leaflet-compatible polygons, each containing an outer ring and optional holes. */
    public function parseKmlPolygons($kml) {
        $xml = @simplexml_load_string($kml, 'SimpleXMLElement', LIBXML_NONET);
        if ($xml === false) throw new Exception('Invalid KML XML');
        $polygons = [];
        foreach ($xml->xpath('//*[local-name()="Polygon"]') ?: [] as $polygon) {
            $rings = [];
            foreach (['outerBoundaryIs', 'innerBoundaryIs'] as $boundary) {
                foreach ($polygon->xpath('./*[local-name()="'.$boundary.'"]/*[local-name()="LinearRing"]/*[local-name()="coordinates"]') ?: [] as $node) {
                    $ring = $this->parseCoordinateBlock((string)$node);
                    if (count($ring) < 3) throw new Exception('Polygon must have at least 3 coordinate points');
                    if ($ring[0] !== $ring[count($ring)-1]) $ring[] = $ring[0];
                    $rings[] = $ring;
                }
                if ($boundary === 'outerBoundaryIs' && !$rings) throw new Exception('Polygon has no outer boundary');
            }
            $polygons[] = $rings;
        }
        return $polygons;
    }

    public function kmlSpatialWkt($kml) {
        $polygons = $this->parseKmlPolygons($kml);
        if (!$polygons) throw new Exception('Map has no polygon boundaries');
        $parts = [];
        foreach ($polygons as $rings) {
            $parts[] = '(' . implode(',', array_map(function($ring) {
                return '(' . implode(',', array_map(fn($c) => $c[1].' '.$c[0], $ring)) . ')';
            }, $rings)) . ')';
        }
        return 'MULTIPOLYGON(' . implode(',', $parts) . ')';
    }

    private function parseCoordinateBlock($raw) {
        $coords = [];
        $tuples = preg_split('/\s+/', trim($raw));

        foreach ($tuples as $tuple) {
            $parts = explode(',', trim($tuple));
            if (count($parts) >= 2) {
                if (!is_numeric($parts[0]) || !is_numeric($parts[1]) || !is_finite((float)$parts[0]) || !is_finite((float)$parts[1]) || abs((float)$parts[1]) > 90) {
                    throw new Exception('Invalid polygon coordinate');
                }
                $lng = (float)$parts[0];
                $lat = (float)$parts[1];

                // Normalize longitude to -180..180
                while ($lng < -180) $lng += 360;
                while ($lng > 180)  $lng -= 360;

                $coords[] = [$lat, $lng];
            }
        }

        return $coords;
    }

    /**
     * Find geocoded businesses that fall within a map's KML polygon
     * using a boundary-inclusive MySQL spatial query.
     *
     * @param int $id Map ID
     * @return array ['polygon' => [[lat,lng],...], 'businesses' => [...]]
     */
    public function getBusinessesInMap($id) {
        $map = $this->getById($id);
        if (!$map) {
            throw new Exception("Map not found");
        }

        $coords = $this->parseKmlCoordinates($map['coordinates']);
        if (count($coords) < 3) {
            throw new Exception("Polygon must have at least 3 coordinate points");
        }

        $wkt = $this->kmlSpatialWkt($map['coordinates']);

        // Query businesses whose geocode falls within the polygon
        $popupColumns = $this->popupColumns('a.NZBN', 'Companies Office', 'NZBN');
        $sql = "
            SELECT
                a.NZBN as id,
                a.ENTITYNAME as name,
                ST_Y(a.geocode) as lat,
                ST_X(a.geocode) as lng,
                $popupColumns,
                (SELECT LEFT(bic.CLASSIFICATIONCODE, 1) FROM nzbn_bic bic WHERE bic.NZBN = a.NZBN LIMIT 1) as bic_code,
                (SELECT GROUP_CONCAT(DISTINCT LEFT(bic.CLASSIFICATIONCODE, 1)) FROM nzbn_bic bic WHERE bic.NZBN = a.NZBN) as bic_codes
            FROM nzbn_registered_office_address a
            WHERE a.geocode IS NOT NULL
              AND ST_Intersects(ST_GeomFromText(?), a.geocode)
        ";

        $stmt = $this->mysqli->prepare($this->tagSql($sql));
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }

        $stmt->bind_param("s", $wkt);
        if (!$stmt->execute()) {
            throw new Exception("Query execution failed: " . $stmt->error);
        }

        $result = $stmt->get_result();
        $businesses = [];

        while ($row = $result->fetch_assoc()) {
            $lat = (float)$row['lat'];
            $lon = (float)$row['lng'];

            $description = "";
            if (!empty($row['description'])) {
                $description = substr($row['description'], 0, 200);
                if (strlen($row['description']) > 200) {
                    $description .= "...";
                }
            }

            $logo_url = "";
            if (!empty($row['logo_data'])) {
                $logo_url = "data:image/png;base64," . base64_encode($row['logo_data']);
            }

            $businesses[] = array_merge($this->popupMedia($row, $row['id'], 'Companies Office'), [
                'id'          => (string)$row['id'],
                'name'        => mb_convert_encoding($row['name'], 'UTF-8', 'UTF-8'),
                'lat'         => $lat,
                'lon'         => $lon,
                'description' => mb_convert_encoding($description, 'UTF-8', 'UTF-8'),
                'logo_url'    => $logo_url,
                'bic_code'    => $row['bic_code'] ?? null,
                'bic_codes'   => array_values(array_filter(explode(',', $row['bic_codes'] ?? ''))),
            ]);
        }

        $stmt->close();

        // Return polygon coords (for frontend rendering) and filtered businesses
        return [
            'name'       => $map['name'],
            'polygon'    => $coords,
            'polygons'   => $this->parseKmlPolygons($map['coordinates']),
            'businesses' => $businesses,
        ];
    }

    /**
     * Get BIC (Business Industry Classification) breakdown and business list
     * for Companies Office entities within a map's KML polygon.
     *
     * @param int $id Map ID
     * @return array ['map_name' => string, 'total' => int, 'breakdown' => [...], 'businesses' => [...]]
     */
    public function getBicBreakdownForMap($id) {
        $map = $this->getById($id);
        if (!$map) {
            throw new Exception("Map not found");
        }

        $coords = $this->parseKmlCoordinates($map['coordinates']);
        if (count($coords) < 3) {
            throw new Exception("Polygon must have at least 3 coordinate points");
        }

        // Ensure polygon is closed
        $first = $coords[0];
        $last  = $coords[count($coords) - 1];
        if ($first[0] !== $last[0] || $first[1] !== $last[1]) {
            $coords[] = $first;
        }

        // Build WKT POLYGON string: POLYGON((lng lat, lng lat, ...))
        $wktPoints = [];
        foreach ($coords as $c) {
            $wktPoints[] = $c[1] . ' ' . $c[0]; // lng lat order for WKT
        }
        $wkt = 'POLYGON((' . implode(',', $wktPoints) . '))';

        $sql = "
            SELECT
                a.NZBN as nzbn,
                a.ENTITYNAME as name,
                CONCAT_WS(', ',
                    NULLIF(TRIM(a.ADDRESS1), ''),
                    NULLIF(TRIM(a.ADDRESS2), ''),
                    NULLIF(TRIM(a.ADDRESS3), ''),
                    NULLIF(TRIM(a.ADDRESS4), ''),
                    NULLIF(TRIM(a.POSTCODE), '')
                ) as address,
                CASE WHEN a.geocode IS NOT NULL
                    THEN CONCAT(ST_Y(a.geocode), ',', ST_X(a.geocode))
                    ELSE NULL
                END as geocode,
                (SELECT LEFT(bic.CLASSIFICATIONCODE, 1)
                 FROM nzbn_bic bic WHERE bic.NZBN = a.NZBN LIMIT 1) as bic_code,
                (SELECT bic.CLASSIFICATIONCODE
                 FROM nzbn_bic bic WHERE bic.NZBN = a.NZBN LIMIT 1) as classification_code,
                (SELECT bic.CLASSIFICATION
                 FROM nzbn_bic bic WHERE bic.NZBN = a.NZBN LIMIT 1) as classification,
                w.Summary as summary,
                CASE WHEN w.Logo IS NOT NULL AND LENGTH(w.Logo) > 0 THEN 1 ELSE 0 END as has_logo
            FROM nzbn_registered_office_address a
            LEFT JOIN WebsiteDownload w ON w.NZBN = a.NZBN AND w.Type = 'Companies Office'
            WHERE a.geocode IS NOT NULL
              AND ST_Intersects(ST_GeomFromText(?), a.geocode)
            ORDER BY a.ENTITYNAME ASC
        ";

        $stmt = $this->mysqli->prepare($this->tagSql($sql));
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }

        $stmt->bind_param("s", $wkt);
        if (!$stmt->execute()) {
            throw new Exception("Query execution failed: " . $stmt->error);
        }

        $result = $stmt->get_result();
        $businesses = [];
        $bicCounts = [];

        while ($row = $result->fetch_assoc()) {
            $bicCode = $row['bic_code'] ?? null;

            $key = $bicCode ?: '__unclassified__';
            if (!isset($bicCounts[$key])) {
                $bicCounts[$key] = 0;
            }
            $bicCounts[$key]++;

            $summary = null;
            if (!empty($row['summary'])) {
                $summary = mb_convert_encoding(
                    substr($row['summary'], 0, 200),
                    'UTF-8', 'UTF-8'
                );
                if (strlen($row['summary']) > 200) {
                    $summary .= '...';
                }
            }

            $businesses[] = [
                'nzbn'                => $row['nzbn'],
                'name'                => mb_convert_encoding($row['name'], 'UTF-8', 'UTF-8'),
                'address'             => mb_convert_encoding($row['address'] ?? '', 'UTF-8', 'UTF-8'),
                'geocode'             => $row['geocode'],
                'bic_code'            => $bicCode,
                'classification_code' => $row['classification_code'],
                'classification'      => $row['classification']
                    ? mb_convert_encoding($row['classification'], 'UTF-8', 'UTF-8')
                    : null,
                'summary'             => $summary,
                'has_logo'            => (bool)$row['has_logo'],
            ];
        }

        $stmt->close();

        // Build breakdown sorted by count descending
        $breakdown = [];
        foreach ($bicCounts as $code => $count) {
            $breakdown[] = [
                'code'  => $code === '__unclassified__' ? null : $code,
                'count' => $count,
            ];
        }

        usort($breakdown, function ($a, $b) {
            return $b['count'] - $a['count'];
        });

        return [
            'map_name'   => $map['name'],
            'total'      => count($businesses),
            'breakdown'  => $breakdown,
            'businesses' => $businesses,
        ];
    }

    /**
     * Get maps with polygon coordinates and area; optionally include spatial business counts.
     * @return array
     */
    public function listAllWithStats($includeBusinessCounts = true) {
        $sql = "SELECT id, name, coordinates FROM maps ORDER BY name ASC";
        $result = $this->mysqli->query($this->tagSql($sql));

        if (!$result) {
            throw new Exception("Query failed: " . $this->mysqli->error);
        }

        $maps = [];
        while ($row = $result->fetch_assoc()) {
            $coords = [];
            $polygons = [];
            $areaSqKm = 0;
            $businessCount = 0;
            $gmBusinessCount = 0;

            try {
                $coords = $this->parseKmlCoordinates($row['coordinates']);
                $polygons = $this->parseKmlPolygons($row['coordinates']);
            } catch (Exception $e) {
                // Skip maps with invalid KML
            }

            if (count($coords) >= 3) {
                $areaSqKm = self::calculatePolygonArea($coords);

                if ($includeBusinessCounts) {

                    $wkt = $this->kmlSpatialWkt($row['coordinates']);

                    // Count businesses within polygon
                    $countSql = "
                        SELECT COUNT(*) as cnt
                        FROM nzbn_registered_office_address a
                        WHERE a.geocode IS NOT NULL
                          AND ST_Intersects(ST_GeomFromText(?), a.geocode)
                    ";
                    $stmt = $this->mysqli->prepare($this->tagSql($countSql));
                    if ($stmt) {
                        $stmt->bind_param("s", $wkt);
                        if ($stmt->execute()) {
                            $businessCount = (int)$stmt->get_result()->fetch_assoc()['cnt'];
                        }
                        $stmt->close();
                    }

                    // Count Google Maps entities within polygon
                    $gmCountSql = "
                        SELECT COUNT(*) as cnt
                        FROM google_maps_entities g
                        WHERE g.geocode IS NOT NULL
                          AND ST_Intersects(ST_GeomFromText(?), g.geocode)
                    ";
                    $gmStmt = $this->mysqli->prepare($this->tagSql($gmCountSql));
                    if ($gmStmt) {
                        $gmStmt->bind_param("s", $wkt);
                        if ($gmStmt->execute()) {
                            $gmBusinessCount = (int)$gmStmt->get_result()->fetch_assoc()['cnt'];
                        }
                        $gmStmt->close();
                    }
                }
            }

            $maps[] = [
                'id'             => (int)$row['id'],
                'name'           => $row['name'],
                'polygon'        => $coords,
                'polygons'       => $polygons,
                'area_sqkm'      => round($areaSqKm, 2),
                'business_count' => $includeBusinessCounts ? $businessCount : null,
                'gm_business_count' => $includeBusinessCounts ? $gmBusinessCount : null,
            ];
        }

        return $maps;
    }

    /**
     * Calculate the area of a polygon on the Earth's surface in square kilometres
     * using the Spherical Excess (Girard's theorem) formula.
     *
     * @param array $coords Array of [lat, lng] pairs in degrees
     * @return float Area in square kilometres
     */
    public static function calculatePolygonArea($coords) {
        $n = count($coords);
        if ($n < 3) return 0;

        // Ensure closed polygon
        $first = $coords[0];
        $last  = $coords[$n - 1];
        if ($first[0] !== $last[0] || $first[1] !== $last[1]) {
            $coords[] = $first;
            $n++;
        }

        // Earth radius in km
        $R = 6371.0;

        // Convert to radians
        $rads = [];
        for ($i = 0; $i < $n; $i++) {
            $rads[] = [
                deg2rad($coords[$i][0]), // lat
                deg2rad($coords[$i][1]), // lng
            ];
        }

        // Spherical excess via cross-product summation
        $total = 0;
        for ($i = 0; $i < $n - 1; $i++) {
            $lat1 = $rads[$i][0];
            $lng1 = $rads[$i][1];
            $lat2 = $rads[$i + 1][0];
            $lng2 = $rads[$i + 1][1];

            $total += ($lng2 - $lng1) * (2 + sin($lat1) + sin($lat2));
        }

        $area = abs($total) * $R * $R / 2.0;
        return $area;
    }

    /**
     * Insert a new map with name and KML coordinates
     * @param string $name
     * @param string $coordinates Raw KML XML string
     * @return int Inserted map ID
     */
    /**
     * Update a map's name and/or coordinates
     * @param int $id
     * @param string $name
     * @param string $coordinates Raw KML XML string
     */
    public function update($id, $name, $coordinates) {
        $stmt = $this->mysqli->prepare("UPDATE maps SET name = ?, coordinates = ? WHERE id = ?");
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }

        $stmt->bind_param("ssi", $name, $coordinates, $id);
        if (!$stmt->execute()) {
            throw new Exception("Update failed: " . $stmt->error);
        }

        if ($stmt->affected_rows === 0 && $this->mysqli->errno) {
            $stmt->close();
            throw new Exception("Map not found");
        }

        $stmt->close();
    }

    /**
     * Delete a map by ID
     * @param int $id
     */
    public function delete($id) {
        $stmt = $this->mysqli->prepare("DELETE FROM maps WHERE id = ?");
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }

        $stmt->bind_param("i", $id);
        if (!$stmt->execute()) {
            throw new Exception("Delete failed: " . $stmt->error);
        }

        if ($stmt->affected_rows === 0) {
            $stmt->close();
            throw new Exception("Map not found");
        }

        $stmt->close();
    }

    /**
     * Get stats for a single map (polygon, area, business count)
     * @param int $id
     * @return array
     */
    public function getStatsById($id) {
        $map = $this->getById($id);
        if (!$map) {
            throw new Exception("Map not found");
        }

        $coords = [];
        $polygons = [];
        $areaSqKm = 0;
        $businessCount = 0;
        $gmBusinessCount = 0;

        try {
            $coords = $this->parseKmlCoordinates($map['coordinates']);
            $polygons = $this->parseKmlPolygons($map['coordinates']);
        } catch (Exception $e) {
            // Invalid KML
        }

        if (count($coords) >= 3) {
            $areaSqKm = self::calculatePolygonArea($coords);

            $wkt = $this->kmlSpatialWkt($map['coordinates']);

            $countSql = "
                SELECT COUNT(*) as cnt
                FROM nzbn_registered_office_address a
                WHERE a.geocode IS NOT NULL
                  AND ST_Intersects(ST_GeomFromText(?), a.geocode)
            ";
            $stmt = $this->mysqli->prepare($this->tagSql($countSql));
            if ($stmt) {
                $stmt->bind_param("s", $wkt);
                if ($stmt->execute()) {
                    $businessCount = (int)$stmt->get_result()->fetch_assoc()['cnt'];
                }
                $stmt->close();
            }

            // Count Google Maps entities within polygon
            $gmCountSql = "
                SELECT COUNT(*) as cnt
                FROM google_maps_entities g
                WHERE g.geocode IS NOT NULL
                  AND ST_Intersects(ST_GeomFromText(?), g.geocode)
            ";
            $gmStmt = $this->mysqli->prepare($this->tagSql($gmCountSql));
            if ($gmStmt) {
                $gmStmt->bind_param("s", $wkt);
                if ($gmStmt->execute()) {
                    $gmBusinessCount = (int)$gmStmt->get_result()->fetch_assoc()['cnt'];
                }
                $gmStmt->close();
            }
        }

        return [
            'id'             => (int)$map['id'],
            'name'           => $map['name'],
            'polygon'        => $coords,
            'polygons'       => $polygons,
            'area_sqkm'      => round($areaSqKm, 2),
            'business_count' => $businessCount,
            'gm_business_count' => $gmBusinessCount,
        ];
    }

    /**
     * Find Google Maps entities that fall within a map's KML polygon,
     * with description and logo from WebsiteDownload.
     *
     * @param int $id Map ID
     * @return array ['polygon' => [[lat,lng],...], 'businesses' => [...]]
     */
    public function getGoogleMapsBusinessesInMap($id) {
        $map = $this->getById($id);
        if (!$map) {
            throw new Exception("Map not found");
        }

        $coords = $this->parseKmlCoordinates($map['coordinates']);
        if (count($coords) < 3) {
            throw new Exception("Polygon must have at least 3 coordinate points");
        }

        $wkt = $this->kmlSpatialWkt($map['coordinates']);

        $popupColumns = $this->popupColumns('CONVERT(g.id USING utf8mb3) COLLATE utf8mb3_bin', 'Google Maps', 'GoogleMapsEntitiesId');
        $sql = "
            SELECT
                g.id,
                g.name,
                ST_Y(g.geocode) as lat,
                ST_X(g.geocode) as lng,
                g.primary_industry,
                $popupColumns
            FROM google_maps_entities g
            WHERE g.geocode IS NOT NULL
              AND ST_Intersects(ST_GeomFromText(?), g.geocode)
        ";

        $stmt = $this->mysqli->prepare($this->tagSql($sql));
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }

        $stmt->bind_param("s", $wkt);
        if (!$stmt->execute()) {
            throw new Exception("Query execution failed: " . $stmt->error);
        }

        $result = $stmt->get_result();
        $businesses = [];

        while ($row = $result->fetch_assoc()) {
            $description = "";
            if (!empty($row['description'])) {
                $description = substr($row['description'], 0, 200);
                if (strlen($row['description']) > 200) {
                    $description .= "...";
                }
            }

            $logo_url = "";
            if (!empty($row['logo_data'])) {
                $logo_url = "data:image/png;base64," . base64_encode($row['logo_data']);
            }

            $businesses[] = array_merge($this->popupMedia($row, $row['id'], 'Google Maps'), [
                'id'               => (string)$row['id'],
                'name'             => mb_convert_encoding($row['name'], 'UTF-8', 'UTF-8'),
                'lat'              => (float)$row['lat'],
                'lon'              => (float)$row['lng'],
                'primary_industry' => mb_convert_encoding($row['primary_industry'] ?? '', 'UTF-8', 'UTF-8'),
                'description'      => mb_convert_encoding($description, 'UTF-8', 'UTF-8'),
                'logo_url'         => $logo_url,
            ]);
        }

        $stmt->close();

        return [
            'name'       => $map['name'],
            'polygon'    => $coords,
            'polygons'   => $this->parseKmlPolygons($map['coordinates']),
            'businesses' => $businesses,
        ];
    }

    /**
     * Get Google Maps entities within a map's KML polygon with full detail fields
     * for the businesses page table (includes address, phone, rating, enrichment flags).
     *
     * @param int $id Map ID
     * @return array Array of business records (no polygon returned — caller doesn't need it)
     */
    public function getGoogleMapsBusinessesDetailedInMap($id) {
        $map = $this->getById($id);
        if (!$map) {
            throw new Exception("Map not found");
        }

        $coords = $this->parseKmlCoordinates($map['coordinates']);
        if (count($coords) < 3) {
            throw new Exception("Polygon must have at least 3 coordinate points");
        }

        // Ensure polygon is closed
        $first = $coords[0];
        $last  = $coords[count($coords) - 1];
        if ($first[0] !== $last[0] || $first[1] !== $last[1]) {
            $coords[] = $first;
        }

        // Build WKT POLYGON string
        $wktPoints = [];
        foreach ($coords as $c) {
            $wktPoints[] = $c[1] . ' ' . $c[0]; // lng lat order for WKT
        }
        $wkt = 'POLYGON((' . implode(',', $wktPoints) . '))';

        $sql = "
            SELECT
                g.id,
                g.name,
                g.website,
                g.primary_industry,
                g.additional_industries,
                g.phone,
                g.opening_hours,
                g.extra_attributes,
                g.rating_virtual,
                CONCAT_WS(', ',
                    NULLIF(CONCAT_WS(' ', NULLIF(g.unit_suite,''), NULLIF(g.street_address,'')), ''),
                    NULLIF(g.suburb,''),
                    NULLIF(g.city,''),
                    NULLIF(g.post_code,'')
                ) as address,
                ST_Y(g.geocode) as lat,
                ST_X(g.geocode) as lng,
                w.Summary as summary,
                CASE WHEN w.Logo IS NOT NULL AND LENGTH(w.Logo) > 0 THEN 1 ELSE 0 END as has_logo,
                CASE WHEN w.Filename IS NOT NULL AND w.Filename <> '' THEN 1 ELSE 0 END as has_download,
                CASE WHEN bm.id IS NOT NULL THEN 1 ELSE 0 END as is_linked,
                bm.co_nzbn as linked_co_nzbn,
                (SELECT sm.social_media FROM business_social_media sm WHERE sm.nzbn = bm.co_nzbn LIMIT 1) as social_media,
                (SELECT wd.BusinessImages FROM WebsiteDownload wd
                    WHERE wd.GoogleMapsEntitiesId = g.id AND wd.Type = 'Google Maps'
                      AND wd.Filename NOT IN ('','N/A','PENDING')
                      AND wd.BusinessImages IS NOT NULL AND wd.BusinessImages <> '[]'
                    ORDER BY wd.DownloadTimestamp DESC, wd.Filename DESC LIMIT 1) as business_images
            FROM google_maps_entities g
            LEFT JOIN WebsiteDownload w ON w.GoogleMapsEntitiesId = g.id AND w.Type = 'Google Maps'
            LEFT JOIN business_matches bm ON bm.gm_id = g.id
            WHERE g.geocode IS NOT NULL
              AND ST_Intersects(ST_GeomFromText(?), g.geocode)
            ORDER BY g.name ASC
        ";

        $stmt = $this->mysqli->prepare($this->tagSql($sql));
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }

        $stmt->bind_param("s", $wkt);
        if (!$stmt->execute()) {
            throw new Exception("Query execution failed: " . $stmt->error);
        }

        $result = $stmt->get_result();
        $businesses = [];

        while ($row = $result->fetch_assoc()) {
            // Parse extra_attributes JSON for rating, review_count, google_maps_uri
            $extra = [];
            if (!empty($row['extra_attributes'])) {
                $extra = json_decode($row['extra_attributes'], true) ?: [];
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

            $geocodeStr = round((float)$row['lat'], 6) . ',' . round((float)$row['lng'], 6);

            $businesses[] = [
                'id'                    => $row['id'],
                'name'                  => mb_convert_encoding($row['name'] ?? '', 'UTF-8', 'UTF-8'),
                'website'               => $row['website'] ?? null,
                'primary_industry'      => mb_convert_encoding($row['primary_industry'] ?? '', 'UTF-8', 'UTF-8'),
                'additional_industries' => $row['additional_industries'] ?? null,
                'phone'                 => $row['phone'] ?? null,
                'rating'                => isset($extra['rating']) ? (float)$extra['rating'] : null,
                'review_count'          => isset($extra['review_count']) ? (int)$extra['review_count'] : null,
                'google_maps_uri'       => $extra['google_maps_uri'] ?? null,
                'address'               => mb_convert_encoding($row['address'] ?? '', 'UTF-8', 'UTF-8'),
                'geocode'               => $geocodeStr,
                'summary'               => $summary,
                'has_logo'              => (bool)$row['has_logo'],
                'has_download'          => (bool)$row['has_download'],
                'is_linked'             => (bool)($row['is_linked'] ?? false),
                'linked_co_nzbn'        => $row['linked_co_nzbn'] ?? null,
                'social_media'          => $socialMedia,
                'business_images'       => $businessImages,
            ];
        }

        $stmt->close();
        return $businesses;
    }

    /**
     * Get linked business pairs (CO ↔ GM) within a map polygon.
     * Returns combined data from both sources for each linked pair.
     */
    public function getLinkedBusinessesInMap($id) {
        $map = $this->getById($id);
        if (!$map) {
            throw new Exception("Map not found");
        }

        $coords = $this->parseKmlCoordinates($map['coordinates']);
        if (count($coords) < 3) {
            throw new Exception("Polygon must have at least 3 coordinate points");
        }

        $first = $coords[0];
        $last  = $coords[count($coords) - 1];
        if ($first[0] !== $last[0] || $first[1] !== $last[1]) {
            $coords[] = $first;
        }

        $wktPoints = [];
        foreach ($coords as $c) {
            $wktPoints[] = $c[1] . ' ' . $c[0];
        }
        $wkt = 'POLYGON((' . implode(',', $wktPoints) . '))';

        $sql = "
            SELECT
                bm.co_nzbn,
                bm.gm_id,
                bm.linked_at,
                a.ENTITYNAME as co_name,
                CONCAT_WS(', ',
                    NULLIF(TRIM(a.ADDRESS1), ''), NULLIF(TRIM(a.ADDRESS2), ''),
                    NULLIF(TRIM(a.ADDRESS3), ''), NULLIF(TRIM(a.ADDRESS4), ''),
                    NULLIF(TRIM(a.POSTCODE), '')
                ) as co_address,
                CASE WHEN a.geocode IS NOT NULL
                    THEN CONCAT(ST_Y(a.geocode), ',', ST_X(a.geocode))
                    ELSE NULL
                END as co_geocode,
                (SELECT w2.WEBSITE FROM nzbn_websites w2 WHERE w2.NZBN = a.NZBN LIMIT 1) as co_website,
                (SELECT sm.social_media FROM business_social_media sm WHERE sm.nzbn = a.NZBN LIMIT 1) as social_media,
                (SELECT wd.BusinessImages FROM WebsiteDownload wd
                    WHERE wd.NZBN = a.NZBN AND wd.Type = 'Companies Office'
                      AND wd.Filename NOT IN ('','N/A','PENDING')
                      AND wd.BusinessImages IS NOT NULL AND wd.BusinessImages <> '[]'
                    ORDER BY wd.DownloadTimestamp DESC, wd.Filename DESC LIMIT 1) as business_images,
                (SELECT bic.CLASSIFICATION FROM nzbn_bic bic WHERE bic.NZBN = a.NZBN LIMIT 1) as co_classification,
                g.name as gm_name,
                CONCAT_WS(', ',
                    NULLIF(CONCAT_WS(' ', NULLIF(g.unit_suite,''), NULLIF(g.street_address,'')), ''),
                    NULLIF(g.suburb,''), NULLIF(g.city,''), NULLIF(g.post_code,'')
                ) as gm_address,
                CASE WHEN g.geocode IS NOT NULL
                    THEN CONCAT(ST_Y(g.geocode), ',', ST_X(g.geocode))
                    ELSE NULL
                END as gm_geocode,
                g.website as gm_website,
                g.primary_industry as gm_industry,
                g.phone as gm_phone,
                g.extra_attributes as gm_extra
            FROM business_matches bm
            INNER JOIN nzbn_registered_office_address a ON a.NZBN = bm.co_nzbn
            INNER JOIN google_maps_entities g ON g.id = bm.gm_id
            WHERE a.geocode IS NOT NULL
              AND ST_Intersects(ST_GeomFromText(?), a.geocode)
            ORDER BY a.ENTITYNAME ASC
        ";

        $stmt = $this->mysqli->prepare($this->tagSql($sql));
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        $stmt->bind_param("s", $wkt);
        if (!$stmt->execute()) {
            throw new Exception("Query execution failed: " . $stmt->error);
        }

        $result = $stmt->get_result();
        $businesses = [];

        while ($row = $result->fetch_assoc()) {
            $extra = [];
            if (!empty($row['gm_extra'])) {
                $extra = json_decode($row['gm_extra'], true) ?: [];
            }

            $socialMedia = null;
            if ($row['social_media'] !== null && $row['social_media'] !== '') {
                $socialMedia = json_decode($row['social_media'], false, 512, JSON_THROW_ON_ERROR);
                if (!($socialMedia instanceof stdClass)) {
                    throw new UnexpectedValueException('Business social_media must contain a JSON object.');
                }
                $socialMedia = get_object_vars($socialMedia);
            }
            $businessImages = $row['business_images'] ? json_decode($row['business_images'], true, 512, JSON_THROW_ON_ERROR) : [];
            if (!is_array($businessImages)) {
                throw new UnexpectedValueException('Business images must contain a JSON array.');
            }

            $businesses[] = [
                'co_nzbn'           => $row['co_nzbn'],
                'co_name'           => mb_convert_encoding($row['co_name'] ?? '', 'UTF-8', 'UTF-8'),
                'co_address'        => mb_convert_encoding($row['co_address'] ?? '', 'UTF-8', 'UTF-8'),
                'co_geocode'        => $row['co_geocode'],
                'co_website'        => $row['co_website'] ?? null,
                'social_media'      => $socialMedia,
                'business_images'   => $businessImages,
                'co_classification' => mb_convert_encoding($row['co_classification'] ?? '', 'UTF-8', 'UTF-8'),
                'gm_id'             => $row['gm_id'],
                'gm_name'           => mb_convert_encoding($row['gm_name'] ?? '', 'UTF-8', 'UTF-8'),
                'gm_address'        => mb_convert_encoding($row['gm_address'] ?? '', 'UTF-8', 'UTF-8'),
                'gm_geocode'        => $row['gm_geocode'],
                'gm_website'        => $row['gm_website'] ?? null,
                'gm_industry'       => mb_convert_encoding($row['gm_industry'] ?? '', 'UTF-8', 'UTF-8'),
                'gm_phone'          => $row['gm_phone'] ?? null,
                'gm_rating'         => isset($extra['rating']) ? (float)$extra['rating'] : null,
                'linked_at'         => $row['linked_at'],
            ];
        }

        $stmt->close();
        return $businesses;
    }

    /**
     * Get businesses within a polygon with full address info, description, and logo.
     *
     * @param array $coords Array of [lat, lng] pairs
     * @return array Array of business records
     */
    public function getBusinessesWithAddressInPolygon($coords) {
        $polyCoords = $coords;
        $first = $polyCoords[0];
        $last  = $polyCoords[count($polyCoords) - 1];
        if ($first[0] !== $last[0] || $first[1] !== $last[1]) {
            $polyCoords[] = $first;
        }

        $wktPoints = [];
        foreach ($polyCoords as $c) {
            $wktPoints[] = $c[1] . ' ' . $c[0];
        }
        $wkt = 'POLYGON((' . implode(',', $wktPoints) . '))';

        $sql = "
            SELECT
                a.NZBN as id,
                a.ENTITYNAME as name,
                ST_Y(a.geocode) as lat,
                ST_X(a.geocode) as lng,
                CONCAT_WS(', ',
                    NULLIF(TRIM(a.ADDRESS1), ''),
                    NULLIF(TRIM(a.ADDRESS2), ''),
                    NULLIF(TRIM(a.ADDRESS3), ''),
                    NULLIF(TRIM(a.ADDRESS4), ''),
                    NULLIF(TRIM(a.POSTCODE), '')
                ) as address,
                w.Summary as description,
                w.Logo as logo_data
            FROM nzbn_registered_office_address a
            LEFT JOIN WebsiteDownload w ON w.NZBN = a.NZBN AND w.Type = 'Companies Office'
            WHERE a.geocode IS NOT NULL
              AND ST_Intersects(ST_GeomFromText(?), a.geocode)
        ";

        $stmt = $this->mysqli->prepare($this->tagSql($sql));
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }

        $stmt->bind_param("s", $wkt);
        if (!$stmt->execute()) {
            throw new Exception("Query execution failed: " . $stmt->error);
        }

        $result = $stmt->get_result();
        $businesses = [];

        while ($row = $result->fetch_assoc()) {
            $lat = (float)$row['lat'];
            $lon = (float)$row['lng'];

            $enriched = !empty($row['description']);
            $description = '';
            if ($enriched) {
                $description = substr($row['description'], 0, 300);
                if (strlen($row['description']) > 300) $description .= '...';
            }

            $logo_url = '';
            if (!empty($row['logo_data'])) {
                $logo_url = 'data:image/png;base64,' . base64_encode($row['logo_data']);
            }

            $businesses[] = [
                'id'          => $row['id'],
                'name'        => mb_convert_encoding($row['name'], 'UTF-8', 'UTF-8'),
                'lat'         => $lat,
                'lon'         => $lon,
                'address'     => mb_convert_encoding($row['address'] ?? '', 'UTF-8', 'UTF-8'),
                'description' => mb_convert_encoding($description, 'UTF-8', 'UTF-8'),
                'logo_url'    => $logo_url,
                'enriched'    => $enriched,
            ];
        }

        $stmt->close();
        return $businesses;
    }

    /**
     * Match Companies Office businesses with Google Maps businesses within a map polygon
     * by name similarity and geocode proximity.
     *
     * @param int $id Map ID
     * @param int $threshold Minimum name similarity percentage (0-100)
     * @param int $maxDistance Maximum geocode distance in meters
     * @return array
     */
    public function matchBusinessesInMap($id, $threshold = 60, $maxDistance = 50, $nameWeight = 70) {
        $map = $this->getById($id);
        if (!$map) {
            throw new Exception("Map not found");
        }

        $coords = $this->parseKmlCoordinates($map['coordinates']);
        if (count($coords) < 3) {
            throw new Exception("Polygon must have at least 3 coordinate points");
        }

        // Ensure polygon is closed
        $first = $coords[0];
        $last  = $coords[count($coords) - 1];
        if ($first[0] !== $last[0] || $first[1] !== $last[1]) {
            $coords[] = $first;
        }

        // Build WKT POLYGON string
        $wktPoints = [];
        foreach ($coords as $c) {
            $wktPoints[] = $c[1] . ' ' . $c[0]; // lng lat order for WKT
        }
        $wkt = 'POLYGON((' . implode(',', $wktPoints) . '))';

        // Fetch CO businesses within the polygon
        $sqlCo = "
            SELECT a.NZBN as id, a.ENTITYNAME as name,
                   ST_Y(a.geocode) as lat, ST_X(a.geocode) as lng,
                   TRIM(a.ADDRESS1) as raw_address1, TRIM(a.ADDRESS2) as raw_address2,
                   CONCAT_WS(', ',
                       NULLIF(TRIM(a.ADDRESS1), ''), NULLIF(TRIM(a.ADDRESS2), ''),
                       NULLIF(TRIM(a.ADDRESS3), ''), NULLIF(TRIM(a.ADDRESS4), ''),
                       NULLIF(TRIM(a.POSTCODE), '')
                   ) as address,
                   (SELECT w2.WEBSITE FROM nzbn_websites w2 WHERE w2.NZBN = a.NZBN LIMIT 1) as website,
                   (SELECT bic.CLASSIFICATION FROM nzbn_bic bic WHERE bic.NZBN = a.NZBN LIMIT 1) as classification,
                   (SELECT GROUP_CONCAT(DISTINCT CONCAT(COALESCE(d.FIRSTNAME,''), ' ', COALESCE(d.LASTNAME,''))
                       ORDER BY d.LASTNAME SEPARATOR ', ')
                    FROM nzbn_director d WHERE d.NZBN = a.NZBN) as directors
            FROM nzbn_registered_office_address a
            WHERE a.geocode IS NOT NULL
              AND ST_Intersects(ST_GeomFromText(?), a.geocode)
        ";
        $stmtCo = $this->mysqli->prepare($this->tagSql($sqlCo));
        if (!$stmtCo) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        $stmtCo->bind_param("s", $wkt);
        if (!$stmtCo->execute()) {
            throw new Exception("Query execution failed: " . $stmtCo->error);
        }
        $resultCo = $stmtCo->get_result();
        $coBusinesses = [];
        while ($row = $resultCo->fetch_assoc()) {
            $coBusinesses[] = [
                'id'             => $row['id'],
                'name'           => mb_convert_encoding($row['name'], 'UTF-8', 'UTF-8'),
                'lat'            => (float)$row['lat'],
                'lng'            => (float)$row['lng'],
                'address'        => mb_convert_encoding($row['address'] ?? '', 'UTF-8', 'UTF-8'),
                'raw_address1'   => $row['raw_address1'] ?? '',
                'raw_address2'   => $row['raw_address2'] ?? '',
                'website'        => $row['website'] ?? null,
                'classification' => mb_convert_encoding($row['classification'] ?? '', 'UTF-8', 'UTF-8'),
                'directors'      => mb_convert_encoding($row['directors'] ?? '', 'UTF-8', 'UTF-8'),
            ];
        }
        $stmtCo->close();

        // Fetch GM businesses within the polygon
        $sqlGm = "
            SELECT g.id, g.name,
                   ST_Y(g.geocode) as lat, ST_X(g.geocode) as lng,
                   g.primary_industry, g.phone, g.website,
                   g.street_address as raw_street,
                   CONCAT_WS(', ',
                       NULLIF(CONCAT_WS(' ', NULLIF(g.unit_suite,''), NULLIF(g.street_address,'')), ''),
                       NULLIF(g.suburb,''), NULLIF(g.city,''), NULLIF(g.post_code,'')
                   ) as address,
                   g.extra_attributes
            FROM google_maps_entities g
            WHERE g.geocode IS NOT NULL
              AND ST_Intersects(ST_GeomFromText(?), g.geocode)
        ";
        $stmtGm = $this->mysqli->prepare($this->tagSql($sqlGm));
        if (!$stmtGm) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        $stmtGm->bind_param("s", $wkt);
        if (!$stmtGm->execute()) {
            throw new Exception("Query execution failed: " . $stmtGm->error);
        }
        $resultGm = $stmtGm->get_result();
        $gmBusinesses = [];
        while ($row = $resultGm->fetch_assoc()) {
            $extra = [];
            if (!empty($row['extra_attributes'])) {
                $extra = json_decode($row['extra_attributes'], true) ?: [];
            }
            $gmBusinesses[] = [
                'id'         => $row['id'],
                'name'       => mb_convert_encoding($row['name'], 'UTF-8', 'UTF-8'),
                'lat'        => (float)$row['lat'],
                'lng'        => (float)$row['lng'],
                'industry'   => mb_convert_encoding($row['primary_industry'] ?? '', 'UTF-8', 'UTF-8'),
                'phone'      => $row['phone'] ?? '',
                'website'    => $row['website'] ?? null,
                'address'    => mb_convert_encoding($row['address'] ?? '', 'UTF-8', 'UTF-8'),
                'raw_street' => $row['raw_street'] ?? '',
                'rating'     => isset($extra['rating']) ? (float)$extra['rating'] : null,
            ];
        }
        $stmtGm->close();

        // Compute street-level address density (how many businesses share each street address)
        $streetDensity = [];
        foreach ($coBusinesses as &$co) {
            $co['_street'] = $this->extractStreetLevel($co['raw_address1'], $co['raw_address2']);
            if ($co['_street'] !== '') {
                $streetDensity[$co['_street']] = ($streetDensity[$co['_street']] ?? 0) + 1;
            }
        }
        unset($co);
        foreach ($gmBusinesses as &$gm) {
            $gm['_street'] = $this->extractStreetLevelGm($gm['raw_street']);
            if ($gm['_street'] !== '') {
                $streetDensity[$gm['_street']] = ($streetDensity[$gm['_street']] ?? 0) + 1;
            }
        }
        unset($gm);

        // Perform matching: bounding box pre-filter + Haversine + name similarity
        $matches = [];
        $degPerMeter = 1.0 / 111320.0; // approximate degrees latitude per meter
        $latRange = $maxDistance * $degPerMeter;

        foreach ($coBusinesses as $co) {
            $coNorm = $this->normalizeName($co['name']);
            $lngRange = $latRange / max(cos(deg2rad($co['lat'])), 0.01);

            foreach ($gmBusinesses as $gm) {
                // Bounding box pre-filter
                if (abs($co['lat'] - $gm['lat']) > $latRange) continue;
                if (abs($co['lng'] - $gm['lng']) > $lngRange) continue;

                // Haversine distance check
                $dist = $this->haversineDistance($co['lat'], $co['lng'], $gm['lat'], $gm['lng']);
                if ($dist > $maxDistance) continue;

                // Name similarity — best of character-level, token-level, and initials
                $gmNorm = $this->normalizeName($gm['name']);
                similar_text($coNorm, $gmNorm, $charPercent);
                $tokenPercent = $this->tokenSimilarity($coNorm, $gmNorm);
                $initialsSim = $this->initialsSimilarity($coNorm, $gmNorm);
                $nameSim = max($charPercent, $tokenPercent, $initialsSim);

                // Address similarity — boost confidence when addresses match
                $addrCharSim = 0.0;
                $addrTokenSim = 0.0;
                $addrSim = 0.0;
                $addrSpec = 1.0;
                if (!empty($co['address']) && !empty($gm['address'])) {
                    $coAddr = $this->normalizeAddress($co['address']);
                    $gmAddr = $this->normalizeAddress($gm['address']);
                    similar_text($coAddr, $gmAddr, $addrCharSim);
                    $addrTokenSim = $this->tokenSimilarity($coAddr, $gmAddr);
                    $addrSim = max($addrCharSim, $addrTokenSim);

                    // Penalise when either address is vague (no street number)
                    $addrSpec = min(
                        $this->addressSpecificity($co['address']),
                        $this->addressSpecificity($gm['address'])
                    );
                }

                // Combined score: name_weight% name + remainder% address (address weight reduced by specificity)
                // If no address data, fall back to name-only score
                $nw = $nameWeight / 100.0;
                $aw = 1.0 - $nw;
                if ($addrSim > 0) {
                    $percent = ($nameSim * $nw) + ($addrSim * $aw * $addrSpec);
                } else {
                    $percent = $nameSim;
                }

                // Address density penalty: reduce score when many businesses share a street
                // address, unless the full addresses are practically identical
                $density = max(
                    $co['_street'] !== '' ? ($streetDensity[$co['_street']] ?? 1) : 1,
                    $gm['_street'] !== '' ? ($streetDensity[$gm['_street']] ?? 1) : 1
                );
                $densityPenalty = 1.0;
                if ($density >= 3) {
                    // Check if full addresses are very similar (same unit = same business)
                    $fullAddrSim = 0.0;
                    if (!empty($co['address']) && !empty($gm['address'])) {
                        similar_text(
                            $this->normalizeAddress($co['address']),
                            $this->normalizeAddress($gm['address']),
                            $fullAddrSim
                        );
                    }
                    if ($fullAddrSim < 85) {
                        // Gentle log penalty: density=3→0.95, 10→0.85, 50→0.72
                        $densityPenalty = max(0.6, 1.0 - 0.03 * log($density, 2));
                        $percent *= $densityPenalty;
                    }
                }

                // Apply threshold to the combined score (not just name)
                if ($percent < $threshold) continue;

                $matches[] = [
                    'co_id'             => $co['id'],
                    'co_name'           => $co['name'],
                    'co_lat'            => $co['lat'],
                    'co_lng'            => $co['lng'],
                    'co_address'        => $co['address'],
                    'co_website'        => $co['website'],
                    'co_classification' => $co['classification'],
                    'co_directors'      => $co['directors'],
                    'gm_id'             => $gm['id'],
                    'gm_name'           => $gm['name'],
                    'gm_lat'            => $gm['lat'],
                    'gm_lng'            => $gm['lng'],
                    'gm_industry'       => $gm['industry'],
                    'gm_phone'          => $gm['phone'],
                    'gm_website'        => $gm['website'],
                    'gm_address'        => $gm['address'],
                    'gm_rating'         => $gm['rating'],
                    'similarity'        => round($percent, 1),
                    'name_similarity'   => round($nameSim, 1),
                    'name_char_sim'     => round($charPercent, 1),
                    'name_token_sim'    => round($tokenPercent, 1),
                    'name_initials_sim' => round($initialsSim, 1),
                    'addr_similarity'   => round($addrSim, 1),
                    'addr_char_sim'     => round($addrCharSim, 1),
                    'addr_token_sim'    => round($addrTokenSim, 1),
                    'addr_specificity'  => round($addrSpec, 2),
                    'addr_density'      => $density,
                    'density_penalty'   => round($densityPenalty, 2),
                    'distance_m'        => round($dist, 1),
                ];
            }
        }

        // Sort by similarity desc, then distance asc
        usort($matches, function($a, $b) {
            if ($a['similarity'] !== $b['similarity']) {
                return $b['similarity'] <=> $a['similarity'];
            }
            return $a['distance_m'] <=> $b['distance_m'];
        });

        // Check which pairs are already linked in business_matches
        $linkedSet = [];
        if (!empty($matches)) {
            $coIds = array_unique(array_column($matches, 'co_id'));
            if (!empty($coIds)) {
                $placeholders = implode(',', array_fill(0, count($coIds), '?'));
                $types = str_repeat('i', count($coIds));
                $sqlLinked = "SELECT co_nzbn, gm_id FROM business_matches WHERE co_nzbn IN ($placeholders)";
                $stmtLinked = $this->mysqli->prepare($this->tagSql($sqlLinked));
                if ($stmtLinked) {
                    $stmtLinked->bind_param($types, ...$coIds);
                    $stmtLinked->execute();
                    $resultLinked = $stmtLinked->get_result();
                    while ($row = $resultLinked->fetch_assoc()) {
                        $linkedSet[$row['co_nzbn'] . '|' . $row['gm_id']] = true;
                    }
                    $stmtLinked->close();
                }
            }
        }

        $linkedCount = 0;
        foreach ($matches as &$m) {
            $key = $m['co_id'] . '|' . $m['gm_id'];
            $m['linked'] = isset($linkedSet[$key]);
            if ($m['linked']) $linkedCount++;
        }
        unset($m);

        return [
            'map_name'     => $map['name'],
            'threshold'    => $threshold,
            'max_distance' => $maxDistance,
            'name_weight'  => $nameWeight,
            'co_total'     => count($coBusinesses),
            'gm_total'     => count($gmBusinesses),
            'match_count'  => count($matches),
            'linked_count' => $linkedCount,
            'matches'      => $matches,
        ];
    }

    /**
     * Normalize a business name for comparison by removing legal suffixes and punctuation.
     */
    private function normalizeName($name) {
        $name = mb_strtolower(trim($name));

        // Remove bracketed content: (2003), (NZ), (Auckland), etc.
        $name = preg_replace('/\([^)]*\)/', '', $name);

        // Remove legal/structural suffixes (may appear in any order at end)
        $suffixes = [
            'limited', 'ltd', 'ltd.', 'incorporated', 'inc', 'inc.',
            'trust', 'trustee', 'trustees', 'holdings', 'group',
            'pty', 'co', 'company', 'corporation', 'corp',
        ];
        // Strip trailing suffixes repeatedly (handles "Holdings Limited")
        $changed = true;
        while ($changed) {
            $changed = false;
            $name = trim($name);
            foreach ($suffixes as $suffix) {
                if (str_ends_with($name, ' ' . $suffix) || $name === $suffix) {
                    $name = rtrim(substr($name, 0, -strlen($suffix)));
                    $changed = true;
                }
            }
        }

        // Remove NZ place names that add noise to matching
        $places = [
            'new zealand', 'aotearoa',
            // Major cities
            'auckland', 'wellington', 'christchurch', 'hamilton', 'tauranga',
            'dunedin', 'palmerston north', 'napier', 'hastings', 'nelson',
            'rotorua', 'new plymouth', 'whangarei', 'invercargill', 'whanganui',
            'gisborne', 'blenheim', 'timaru', 'taupo', 'masterton',
            // Auckland suburbs
            'penrose', 'mt eden', 'mount eden', 'newmarket', 'parnell',
            'ponsonby', 'grey lynn', 'mt albert', 'mount albert', 'avondale',
            'mt roskill', 'mount roskill', 'onehunga', 'mangere', 'otahuhu',
            'papatoetoe', 'manukau', 'botany', 'howick', 'pakuranga',
            'east tamaki', 'mt wellington', 'mount wellington', 'ellerslie',
            'remuera', 'epsom', 'grafton', 'cbd', 'takapuna', 'devonport',
            'northcote', 'birkenhead', 'glenfield', 'albany', 'north shore',
            'henderson', 'te atatu', 'glen eden', 'titirangi', 'new lynn',
            'papakura', 'pukekohe', 'drury', 'flat bush', 'sylvia park',
            // Wellington suburbs
            'lower hutt', 'upper hutt', 'petone', 'porirua', 'kapiti',
            'paraparaumu', 'johnsonville', 'karori', 'miramar', 'kilbirnie',
            // Christchurch suburbs
            'riccarton', 'hornby', 'papanui', 'shirley', 'linwood',
            // Regional
            'north island', 'south island', 'waikato', 'bay of plenty',
            'canterbury', 'otago', 'hawkes bay', "hawke's bay", 'manawatu',
            'taranaki', 'southland', 'northland', 'marlborough',
        ];
        // Sort longest first to avoid partial matches
        usort($places, function($a, $b) { return strlen($b) - strlen($a); });
        foreach ($places as $place) {
            $name = preg_replace('/\b' . preg_quote($place, '/') . '\b/', '', $name);
        }

        // Remove standalone short filler words
        $name = preg_replace('/\b(nz|the|and|of|for|at|in|on)\b/', '', $name);

        // Remove all non-letter, non-number, non-space characters
        $name = preg_replace('/[^\p{L}\p{N}\s]/u', '', $name);
        // Collapse whitespace
        $name = preg_replace('/\s+/', ' ', trim($name));

        return $name;
    }

    /**
     * Normalize an address for comparison.
     * Strips punctuation, standardizes common abbreviations, lowercases.
     */
    private function normalizeAddress($addr) {
        $addr = mb_strtolower(trim($addr));

        // Standardize common NZ address abbreviations
        $replacements = [
            '/\bstreet\b/'    => 'st',
            '/\broad\b/'      => 'rd',
            '/\bavenue\b/'    => 'ave',
            '/\bdrive\b/'     => 'dr',
            '/\bplace\b/'     => 'pl',
            '/\bcrescent\b/'  => 'cres',
            '/\bterrace\b/'   => 'tce',
            '/\blane\b/'      => 'ln',
            '/\bboulevard\b/' => 'blvd',
            '/\bhighway\b/'   => 'hwy',
            '/\blevel\b/'     => 'lvl',
            '/\bfloor\b/'     => 'flr',
            '/\bunit\b/'      => 'u',
            '/\bsuite\b/'     => 'ste',
        ];
        $addr = preg_replace(array_keys($replacements), array_values($replacements), $addr);

        // Remove country
        $addr = preg_replace('/\b(new zealand|nz)\b/', '', $addr);

        // Remove punctuation except numbers and letters
        $addr = preg_replace('/[^\p{L}\p{N}\s]/u', '', $addr);
        // Collapse whitespace
        $addr = preg_replace('/\s+/', ' ', trim($addr));

        return $addr;
    }

    /**
     * Extract street-level address from CO ADDRESS1/ADDRESS2 fields.
     * In NZ Companies Office data, ADDRESS1 may be a unit/level prefix,
     * in which case ADDRESS2 holds the actual street.
     */
    private function extractStreetLevel($addr1, $addr2) {
        $addr1 = strtolower(trim($addr1 ?? ''));
        $addr2 = strtolower(trim($addr2 ?? ''));

        // If addr1 looks like a unit/level/PO prefix, the street is in addr2
        if (preg_match('/^(unit|suite|level|floor|flat|apt|apartment|room|shop|office|po box|private bag)\b/i', $addr1)
            || preg_match('/^\d+[a-z]?$/i', $addr1)       // bare number like "5" or "12A"
            || preg_match('/^\d+\s*\/\s*\d+/i', $addr1)   // "5/123" style
        ) {
            return $addr2;
        }
        // Strip leading unit-style prefix from addr1 itself (e.g. "5/123 Queen St" → "123 queen st")
        $street = preg_replace('/^\d+\s*\/\s*/', '', $addr1);
        return trim($street);
    }

    /**
     * Extract street-level address from a Google Maps street_address field.
     */
    private function extractStreetLevelGm($rawStreet) {
        $s = strtolower(trim($rawStreet ?? ''));
        // Strip leading unit-style prefix
        $s = preg_replace('/^\d+\s*\/\s*/', '', $s);
        return trim($s);
    }

    /**
     * Check if a short token could be an abbreviation/initials of a longer token or phrase.
     * e.g. "sp" matches "sunproof" (first letters S+P from SunProof),
     * or "sp" matches initials of "sunproof products".
     */
    private function initialsSimilarity($a, $b) {
        $tokensA = array_values(array_unique(array_filter(explode(' ', $a))));
        $tokensB = array_values(array_unique(array_filter(explode(' ', $b))));
        if (empty($tokensA) || empty($tokensB)) return 0.0;

        // Try both directions: A's tokens as abbreviations of B, and vice versa
        $scoreAB = $this->checkInitialsMatch($tokensA, $tokensB);
        $scoreBA = $this->checkInitialsMatch($tokensB, $tokensA);

        return max($scoreAB, $scoreBA);
    }

    /**
     * Check if tokens in $short could be abbreviations of tokens in $long.
     */
    private function checkInitialsMatch($tokensA, $tokensB) {
        $matched = 0;
        $total = count($tokensA);

        foreach ($tokensA as $ta) {
            // Direct match
            if (in_array($ta, $tokensB)) {
                $matched++;
                continue;
            }

            // Check if $ta is initials of multiple words in $tokensB
            // e.g. "sp" = first letters of "sun" + "proof" or initials from "sunproof"
            if (strlen($ta) <= 4 && strlen($ta) >= 2) {
                // Check if $ta matches first letters of consecutive $tokensB words
                $initials = '';
                foreach ($tokensB as $tb) {
                    $initials .= mb_substr($tb, 0, 1);
                }
                if (strpos($initials, $ta) !== false) {
                    $matched++;
                    continue;
                }

                // Check if $ta matches CamelCase-style initials within a single word
                // e.g. "sp" from "SunProof" — check if letters appear in order at word boundaries
                foreach ($tokensB as $tb) {
                    if (strlen($tb) > strlen($ta) && $this->matchesInternalInitials($ta, $tb)) {
                        $matched++;
                        continue 2;
                    }
                }
            }

            // Check if token is a prefix of any token in B (min 3 chars)
            if (strlen($ta) >= 3) {
                foreach ($tokensB as $tb) {
                    if (str_starts_with($tb, $ta)) {
                        $matched++;
                        continue 2;
                    }
                }
            }
        }

        return $total > 0 ? ($matched / $total) * 100.0 : 0.0;
    }

    /**
     * Check if short string's characters appear in order within the longer word
     * at "natural" positions (start of word or after consonant-vowel boundaries).
     */
    private function matchesInternalInitials($initials, $word) {
        $pos = 0;
        for ($i = 0; $i < strlen($initials); $i++) {
            $found = strpos($word, $initials[$i], $pos);
            if ($found === false) return false;
            $pos = $found + 1;
        }
        // Only count as initials if the first char matches the word start
        return $initials[0] === $word[0];
    }

    /**
     * Determine how specific an address is (0.0 to 1.0).
     * Addresses with street numbers are more specific and reliable.
     */
    private function addressSpecificity($addr) {
        // Check if address starts with or contains a street number
        if (preg_match('/\b\d+[a-z]?\b/i', $addr)) {
            return 1.0; // Has a street number — specific
        }
        // No street number — could be a suburb, PO box, or general area
        return 0.3;
    }

    /**
     * Calculate token-based (Jaccard) similarity between two strings.
     * Returns percentage 0-100. Good for names with extra/missing words.
     */
    private function tokenSimilarity($a, $b) {
        $tokensA = array_unique(array_filter(explode(' ', $a)));
        $tokensB = array_unique(array_filter(explode(' ', $b)));
        if (empty($tokensA) && empty($tokensB)) return 100.0;
        if (empty($tokensA) || empty($tokensB)) return 0.0;

        $intersection = count(array_intersect($tokensA, $tokensB));
        $union = count(array_unique(array_merge($tokensA, $tokensB)));

        return $union > 0 ? ($intersection / $union) * 100.0 : 0.0;
    }

    /**
     * Calculate Haversine distance between two points in meters.
     */
    private function haversineDistance($lat1, $lon1, $lat2, $lon2) {
        $R = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $R * $c;
    }

    /**
     * Bulk-link CO↔GM business pairs.
     * @param array $pairs Array of ['co_nzbn' => int, 'gm_id' => string]
     * @return int Number of rows inserted
     */
    public function linkBusinesses($pairs) {
        $stmt = $this->mysqli->prepare(
            $this->tagSql("INSERT IGNORE INTO business_matches (co_nzbn, gm_id) VALUES (?, ?)")
        );
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        $count = 0;
        foreach ($pairs as $p) {
            $coNzbn = (int)$p['co_nzbn'];
            $gmId   = (string)$p['gm_id'];
            $stmt->bind_param("is", $coNzbn, $gmId);
            if ($stmt->execute()) {
                $count += $stmt->affected_rows;
            }
        }
        $stmt->close();
        return $count;
    }

    /**
     * Bulk-unlink CO↔GM business pairs.
     * @param array $pairs Array of ['co_nzbn' => int, 'gm_id' => string]
     * @return int Number of rows deleted
     */
    public function unlinkBusinesses($pairs) {
        $stmt = $this->mysqli->prepare(
            $this->tagSql("DELETE FROM business_matches WHERE co_nzbn = ? AND gm_id = ?")
        );
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }
        $count = 0;
        foreach ($pairs as $p) {
            $coNzbn = (int)$p['co_nzbn'];
            $gmId   = (string)$p['gm_id'];
            $stmt->bind_param("is", $coNzbn, $gmId);
            if ($stmt->execute()) {
                $count += $stmt->affected_rows;
            }
        }
        $stmt->close();
        return $count;
    }

    public function insert($name, $coordinates) {
        $stmt = $this->mysqli->prepare("INSERT INTO maps (name, coordinates) VALUES (?, ?)");
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $this->mysqli->error);
        }

        $stmt->bind_param("ss", $name, $coordinates);
        if (!$stmt->execute()) {
            throw new Exception("Insert failed: " . $stmt->error);
        }

        $id = (int)$stmt->insert_id;
        $stmt->close();

        return $id;
    }

    public function close() {
        if ($this->mysqli) {
            $this->mysqli->close();
        }
    }
}
