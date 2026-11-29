<?php
/**
 * KML Manager Class
 * Handles all KML file operations: upload, parse, store, and query
 *
 * Usage:
 *   $kml = new KMLManager($config);
 *   $kml->uploadAndProcess('/path/to/file.kml', 'Q1 Expansion');
 *   $businesses = $kml->findBusinessesInFeature($feature_id);
 */

require_once __DIR__ . '/PageSession.php';

class KMLManager {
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

        $this->mysqli->set_charset("utf8mb4");
    }

    /** Prefix a SQL string with the page session tracking comment. */
    private function tagSql($sql) {
        return PageSession::sqlPrefix() . $sql;
    }

    /**
     * Upload and process a KML file
     */
    public function uploadAndProcess($filePath, $projectName = null) {
        if (!file_exists($filePath)) {
            throw new Exception("File not found: $filePath");
        }

        $filename = basename($filePath);
        $fileSize = filesize($filePath);
        $rawKml = file_get_contents($filePath);

        // Store KML file record
        $kmlId = $this->storeKmlFile(
            pathinfo($filename, PATHINFO_FILENAME),
            $filename,
            $filePath,
            $fileSize,
            $rawKml,
            $projectName
        );

        // Parse and process KML
        $this->processKmlFile($kmlId, $rawKml);

        return $kmlId;
    }

    /**
     * Store KML file metadata
     */
    private function storeKmlFile($name, $filename, $filePath, $fileSize, $rawKml, $projectName) {
        $stmt = $this->mysqli->prepare("
            INSERT INTO kml_files (name, filename, file_path, file_size, raw_kml, project_name, STATUS)
            VALUES (?, ?, ?, ?, ?, ?, 'processing')
        ");

        $stmt->bind_param('ssssss', $name, $filename, $filePath, $fileSize, $rawKml, $projectName);

        if (!$stmt->execute()) {
            throw new Exception("Error storing KML file: " . $stmt->error);
        }

        return $this->mysqli->insert_id;
    }

    /**
     * Parse KML XML and extract features
     */
    private function processKmlFile($kmlId, $rawKml) {
        try {
            $xml = new SimpleXMLElement($rawKml);
            $namespaces = $xml->getNamespaces(true);
            $kml = $xml->children($namespaces['']);

            $placemarkCount = 0;

            // Iterate through Placemarks in the KML
            foreach ($kml->Document->Placemark as $placemark) {
                $name = (string)$placemark->name;
                $description = (string)$placemark->description;

                // Handle Polygon geometries
                if ($placemark->Polygon) {
                    $featureId = $this->storePolygonFeature(
                        $kmlId,
                        $name,
                        $placemark->Polygon,
                        $rawKml
                    );
                    $placemarkCount++;
                }

                // Handle MultiPolygon geometries
                if ($placemark->MultiGeometry) {
                    foreach ($placemark->MultiGeometry->Polygon as $polygon) {
                        $featureId = $this->storePolygonFeature(
                            $kmlId,
                            $name,
                            $polygon,
                            $rawKml
                        );
                        $placemarkCount++;
                    }
                }
            }

            // Update KML file status to processed
            $this->updateKmlStatus($kmlId, 'processed');

            // Calculate and store statistics
            $this->calculateKmlStatistics($kmlId);

            return $placemarkCount;

        } catch (Exception $e) {
            $this->updateKmlStatus($kmlId, 'error', $e->getMessage());
            throw $e;
        }
    }

    /**
     * Store a polygon feature from KML
     */
    private function storePolygonFeature($kmlId, $featureName, $polygon, $rawKml) {
        // Extract outer boundary coordinates
        $coordinates = [];
        $bbox = ['minLat' => PHP_FLOAT_MAX, 'maxLat' => -PHP_FLOAT_MAX, 'minLng' => PHP_FLOAT_MAX, 'maxLng' => -PHP_FLOAT_MAX];

        if ($polygon->outerBoundaryIs) {
            foreach ($polygon->outerBoundaryIs->LinearRing->coordinates as $coordString) {
                $coords = $this->parseCoordinates((string)$coordString);
                foreach ($coords as $coord) {
                    $coordinates[] = $coord;

                    // Update bounding box
                    $bbox['minLat'] = min($bbox['minLat'], $coord[1]);
                    $bbox['maxLat'] = max($bbox['maxLat'], $coord[1]);
                    $bbox['minLng'] = min($bbox['minLng'], $coord[0]);
                    $bbox['maxLng'] = max($bbox['maxLng'], $coord[0]);
                }
            }
        }

        // Build WKT polygon string
        $wktCoordinates = implode(', ', array_map(
            function($coord) { return $coord[0] . ' ' . $coord[1]; },
            $coordinates
        ));
        $wkt = "POLYGON(($wktCoordinates))";

        // Build GeoJSON
        $geojson = json_encode([
            'type' => 'Feature',
            'properties' => [
                'name' => $featureName,
            ],
            'geometry' => [
                'type' => 'Polygon',
                'coordinates' => [array_map(function($c) { return [$c[0], $c[1], $c[2] ?? 0]; }, $coordinates)]
            ]
        ]);

        // Store feature
        $stmt = $this->mysqli->prepare("
            INSERT INTO kml_features (
                kml_file_id, feature_name, feature_type, geojson_feature,
                bbox_min_lat, bbox_max_lat, bbox_min_lng, bbox_max_lng, geometry
            ) VALUES (?, ?, 'Polygon', ?, ?, ?, ?, ?, ST_GeomFromText(?))
        ");

        $bbox['minLat'] = (float)$bbox['minLat'];
        $bbox['maxLat'] = (float)$bbox['maxLat'];
        $bbox['minLng'] = (float)$bbox['minLng'];
        $bbox['maxLng'] = (float)$bbox['maxLng'];

        $stmt->bind_param(
            'issdddds',
            $kmlId,
            $featureName,
            $geojson,
            $bbox['minLat'],
            $bbox['maxLat'],
            $bbox['minLng'],
            $bbox['maxLng'],
            $wkt
        );

        if (!$stmt->execute()) {
            throw new Exception("Error storing feature: " . $stmt->error);
        }

        $featureId = $this->mysqli->insert_id;

        // Store individual coordinates
        $ringIndex = 0;
        $coordOrder = 1;

        foreach ($coordinates as $coord) {
            $lon = $coord[0];
            $lat = $coord[1];
            $elevation = $coord[2] ?? null;

            $coordStmt = $this->mysqli->prepare("
                INSERT INTO kml_coordinates (kml_feature_id, ring_index, coord_order, longitude, latitude, elevation)
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            $coordStmt->bind_param('iiiddd', $featureId, $ringIndex, $coordOrder, $lon, $lat, $elevation);

            if (!$coordStmt->execute()) {
                throw new Exception("Error storing coordinate: " . $coordStmt->error);
            }

            $coordOrder++;
        }

        return $featureId;
    }

    /**
     * Parse KML coordinate string
     * Format: "-185.19857,−36.93103,0 -185.19840,-36.92870,0 ..."
     */
    private function parseCoordinates($coordString) {
        $coordinates = [];
        $tuples = array_filter(explode(' ', trim($coordString)));

        foreach ($tuples as $tuple) {
            $parts = explode(',', trim($tuple));
            if (count($parts) >= 2) {
                $coordinates[] = [
                    (float)$parts[0],  // longitude
                    (float)$parts[1],  // latitude
                    isset($parts[2]) ? (float)$parts[2] : 0  // elevation
                ];
            }
        }

        return $coordinates;
    }

    /**
     * Find all businesses within a KML feature
     */
    public function findBusinessesInFeature($featureId) {
        $result = $this->mysqli->query($this->tagSql("
            SELECT
                a.NZBN,
                a.ENTITYNAME,
                a.ADDRESS1,
                ST_Y(a.geocode) as lat,
                ST_X(a.geocode) as lng
            FROM nzbn_registered_office_address a
            WHERE a.geocode IS NOT NULL
              AND ST_Contains(
                    (SELECT geometry FROM kml_features WHERE id = $featureId),
                    a.geocode
              )
        "));

        $businesses = [];
        while ($row = $result->fetch_assoc()) {
            $businesses[] = $row;
        }

        return $businesses;
    }

    /**
     * Store business-KML mapping
     */
    public function mapBusinessesToFeature($featureId) {
        $businesses = $this->findBusinessesInFeature($featureId);

        $stmt = $this->mysqli->prepare("
            INSERT INTO kml_business_mapping (
                kml_feature_id, business_nzbn, business_name, business_lat, business_lng, inside_polygon, verified_at
            ) VALUES (?, ?, ?, ?, ?, 1, NOW())
            ON DUPLICATE KEY UPDATE verified_at = NOW()
        ");

        $inserted = 0;
        foreach ($businesses as $business) {
            $lat = (float)$business['lat'];
            $lng = (float)$business['lng'];

            $stmt->bind_param('idsdd', $featureId, $business['NZBN'], $business['ENTITYNAME'], $lat, $lng);

            if (!$stmt->execute()) {
                // Continue on duplicate key errors
                continue;
            }

            $inserted++;
        }

        return $inserted;
    }

    /**
     * Get businesses for a KML feature with enrichment data
     */
    public function getBusinessesWithEnrichment($featureId) {
        $result = $this->mysqli->query($this->tagSql("
            SELECT
                kbm.business_nzbn,
                kbm.business_name,
                kbm.business_lat,
                kbm.business_lng,
                w.Summary as description,
                w.Logo as logo_binary,
                kbm.created_at as added_to_kml
            FROM kml_business_mapping kbm
            LEFT JOIN WebsiteDownload w ON kbm.business_nzbn = w.NZBN AND w.Type = 'Companies Office'
            WHERE kbm.kml_feature_id = $featureId
              AND kbm.inside_polygon = TRUE
            ORDER BY kbm.business_name
        "));

        $businesses = [];
        while ($row = $result->fetch_assoc()) {
            $businesses[] = $row;
        }

        return $businesses;
    }

    /**
     * Calculate and store KML statistics
     */
    private function calculateKmlStatistics($kmlId) {
        // Get counts
        $features = $this->mysqli->query($this->tagSql("
            SELECT COUNT(*) as cnt FROM kml_features WHERE kml_file_id = $kmlId
        "))->fetch_assoc();

        $coordinates = $this->mysqli->query($this->tagSql("
            SELECT COUNT(*) as cnt
            FROM kml_coordinates kc
            INNER JOIN kml_features kf ON kc.kml_feature_id = kf.id
            WHERE kf.kml_file_id = $kmlId
        "))->fetch_assoc();

        $businesses = $this->mysqli->query($this->tagSql("
            SELECT COUNT(*) as cnt
            FROM kml_business_mapping kbm
            INNER JOIN kml_features kf ON kbm.kml_feature_id = kf.id
            WHERE kf.kml_file_id = $kmlId AND kbm.inside_polygon = TRUE
        "))->fetch_assoc();

        // Get bounds
        $bounds = $this->mysqli->query($this->tagSql("
            SELECT
                MIN(bbox_min_lat) as min_lat,
                MAX(bbox_max_lat) as max_lat,
                MIN(bbox_min_lng) as min_lng,
                MAX(bbox_max_lng) as max_lng
            FROM kml_features
            WHERE kml_file_id = $kmlId
        "))->fetch_assoc();

        // Store statistics
        $stmt = $this->mysqli->prepare("
            INSERT INTO kml_statistics (
                kml_file_id, total_features, total_coordinates, total_businesses_found,
                min_latitude, max_latitude, min_longitude, max_longitude, calculated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
                total_features = VALUES(total_features),
                total_coordinates = VALUES(total_coordinates),
                total_businesses_found = VALUES(total_businesses_found),
                calculated_at = NOW()
        ");

        $stmt->bind_param(
            'iiidddd',
            $kmlId,
            $features['cnt'],
            $coordinates['cnt'],
            $businesses['cnt'],
            $bounds['min_lat'],
            $bounds['max_lat'],
            $bounds['min_lng'],
            $bounds['max_lng']
        );

        $stmt->execute();
    }

    /**
     * Update KML file status
     */
    private function updateKmlStatus($kmlId, $status, $errorMessage = null) {
        $stmt = $this->mysqli->prepare("
            UPDATE kml_files
            SET STATUS = ?, error_message = ?, processed_at = NOW()
            WHERE id = ?
        ");

        $stmt->bind_param('ssi', $status, $errorMessage, $kmlId);
        $stmt->execute();
    }

    /**
     * Get KML file details
     */
    public function getKmlFile($kmlId) {
        $result = $this->mysqli->query($this->tagSql("
            SELECT
                kf.*,
                ks.total_features,
                ks.total_coordinates,
                ks.total_businesses_found
            FROM kml_files kf
            LEFT JOIN kml_statistics ks ON kf.id = ks.kml_file_id
            WHERE kf.id = $kmlId
        "));

        return $result->fetch_assoc();
    }

    /**
     * List all KML files with statistics
     */
    public function listKmlFiles() {
        $result = $this->mysqli->query($this->tagSql("
            SELECT
                kf.id,
                kf.name,
                kf.project_name,
                kf.STATUS,
                ks.total_features,
                ks.total_businesses_found,
                kf.created_at,
                kf.processed_at
            FROM kml_files kf
            LEFT JOIN kml_statistics ks ON kf.id = ks.kml_file_id
            ORDER BY kf.created_at DESC
        "));

        $files = [];
        while ($row = $result->fetch_assoc()) {
            $files[] = $row;
        }

        return $files;
    }

    /**
     * Delete a KML file and all associated data
     */
    public function deleteKmlFile($kmlId) {
        // Cascading deletes will handle related records
        $stmt = $this->mysqli->prepare("DELETE FROM kml_files WHERE id = ?");
        $stmt->bind_param('i', $kmlId);
        return $stmt->execute();
    }

    public function __destruct() {
        if ($this->mysqli) {
            $this->mysqli->close();
        }
    }
}
?>
