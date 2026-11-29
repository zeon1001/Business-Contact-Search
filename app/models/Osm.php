<?php
/**
 * OpenStreetMap Database Model
 * Queries the PostGIS/osm2pgsql database for points of interest within a polygon.
 */

class Osm {
    private $pdo;

    public function __construct($config) {
        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s',
            $config['osm']['host'],
            $config['osm']['port'],
            $config['osm']['db']
        );

        $this->pdo = new PDO(
            $dsn,
            $config['osm']['user'],
            $config['osm']['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }

    /**
     * Find POIs (schools, shops, businesses, places of worship, etc.)
     * within a polygon defined by lat/lng coordinate pairs.
     *
     * @param array $coords Array of [lat, lng] pairs (EPSG:4326)
     * @return array Array of POI records
     */
    public function searchManagedBusinesses($name, $linkedRecords = []) {
        $rows = [];
        foreach (['point'=>'node', 'polygon'=>'way'] as $table=>$type) {
            $sourceExpression = "CASE WHEN osm_id < 0 THEN 'relation/' || ABS(osm_id)::text ELSE '$type/' || osm_id::text END";
            $sql = "SELECT $sourceExpression source_record_id,
                name, CONCAT_WS(' ', tags->'addr:housenumber', tags->'addr:street') street_address,
                tags->'addr:unit' unit_suite, tags->'addr:suburb' suburb, tags->'addr:city' city, tags->'addr:postcode' postcode,
                tags->'addr:state' region,
                CASE WHEN UPPER(TRIM(tags->'addr:country')) IN ('NZ','NEW ZEALAND','NZL') THEN 'NZ' WHEN LENGTH(TRIM(tags->'addr:country'))=2 THEN UPPER(TRIM(tags->'addr:country')) ELSE NULL END country_code,
                COALESCE(tags->'contact:phone',tags->'phone') phone,
                COALESCE(tags->'contact:email',tags->'email') email,
                COALESCE(tags->'contact:website',tags->'website') website_url,
                tags->'description' description,
                COALESCE(shop,amenity,tags->'office',tags->'craft') industry_name,
                ST_Y(ST_Transform(ST_Centroid(way),4326)) latitude,
                ST_X(ST_Transform(ST_Centroid(way),4326)) longitude
                FROM planet_osm_$table WHERE %FILTER% LIMIT 15";
            $s = $this->pdo->prepare(str_replace('%FILTER%',"name ILIKE :name ESCAPE '!'",$sql));
            $s->execute(['name'=>'%' . strtr($name,['!'=>'!!','%'=>'!%','_'=>'!_']) . '%']);
            $rows = array_merge($rows,$s->fetchAll(PDO::FETCH_ASSOC));
            foreach ($linkedRecords as $record) {
                $s = $this->pdo->prepare(str_replace('%FILTER%',"($sourceExpression)=:record",$sql));
                $s->execute(['record'=>$record]);
                $rows = array_merge($rows,$s->fetchAll(PDO::FETCH_ASSOC));
            }
        }
        return $rows;
    }

    public function getPoisInPolygon($coords, $wkt = null) {
        $wkt = $wkt ?? $this->buildClosedWkt($coords);

        // Query points and polygon centroids from OSM tables.
        // Columns: shop, amenity are direct columns; office, craft live in hstore tags.
        // Use exist(tags, 'key') instead of tags ? 'key' to avoid PDO placeholder conflict.
        // Use ST_Intersects for spatial match; transform our 4326 polygon to 3857.
        $sql = "
            SELECT name, lat, lon, business_type FROM (
                (
                    SELECT
                        name,
                        ST_Y(ST_Transform(way, 4326)) AS lat,
                        ST_X(ST_Transform(way, 4326)) AS lon,
                        COALESCE(shop, amenity, tags->'office', tags->'craft') AS business_type
                    FROM planet_osm_point
                    WHERE (shop IS NOT NULL OR amenity IS NOT NULL
                           OR exist(tags, 'office') OR exist(tags, 'craft'))
                      AND ST_Intersects(way, ST_Transform(ST_GeomFromText(:wkt1, 4326), 3857))
                )
                UNION ALL
                (
                    SELECT
                        name,
                        ST_Y(ST_Transform(ST_Centroid(way), 4326)) AS lat,
                        ST_X(ST_Transform(ST_Centroid(way), 4326)) AS lon,
                        COALESCE(shop, amenity, tags->'office', tags->'craft') AS business_type
                    FROM planet_osm_polygon
                    WHERE (shop IS NOT NULL OR amenity IS NOT NULL
                           OR exist(tags, 'office') OR exist(tags, 'craft'))
                      AND ST_Intersects(way, ST_Transform(ST_GeomFromText(:wkt2, 4326), 3857))
                )
            ) sub
            ORDER BY business_type, name
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':wkt1' => $wkt, ':wkt2' => $wkt]);

        $pois = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $pois[] = [
                'name'          => $row['name'] ? mb_convert_encoding($row['name'], 'UTF-8', 'UTF-8') : 'Unnamed',
                'lat'           => (float)$row['lat'],
                'lon'           => (float)$row['lon'],
                'business_type' => $row['business_type'] ?? 'unknown',
            ];
        }

        return $pois;
    }

    /**
     * Get street count and total length (km) within a polygon.
     *
     * @param array $coords Array of [lat, lng] pairs (EPSG:4326)
     * @return array ['count' => int, 'total_km' => float]
     */
    public function getStreetStatsInPolygon($coords, $wkt = null) {
        $wkt = $wkt ?? $this->buildClosedWkt($coords);

        $sql = "
            SELECT
                COUNT(DISTINCT name) AS street_count,
                COALESCE(SUM(ST_Length(ST_Transform(way, 4326)::geography)) / 1000.0, 0) AS total_km
            FROM planet_osm_line
            WHERE highway IS NOT NULL
              AND name IS NOT NULL AND name != ''
              AND ST_Intersects(way, ST_Transform(ST_GeomFromText(:wkt, 4326), 3857))
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':wkt' => $wkt]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'count'    => (int)($row['street_count'] ?? 0),
            'total_km' => round((float)($row['total_km'] ?? 0), 2),
        ];
    }

    /**
     * Get detailed street data (name, length, geometry) within a polygon.
     * Segments of the same named street are merged.
     *
     * @param array $coords Array of [lat, lng] pairs (EPSG:4326)
     * @return array Array of street records with name, length_km, geojson
     */
    public function getStreetsInPolygon($coords) {
        $wkt = $this->buildClosedWkt($coords);

        $sql = "
            SELECT
                name,
                SUM(ST_Length(ST_Transform(way, 4326)::geography)) / 1000.0 AS length_km,
                ST_AsGeoJSON(ST_Collect(ST_Transform(way, 4326))) AS geojson
            FROM planet_osm_line
            WHERE highway IS NOT NULL
              AND name IS NOT NULL AND name != ''
              AND ST_Intersects(way, ST_Transform(ST_GeomFromText(:wkt, 4326), 3857))
            GROUP BY name
            ORDER BY name
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':wkt' => $wkt]);

        $streets = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $streets[] = [
                'name'      => $row['name'] ? mb_convert_encoding($row['name'], 'UTF-8', 'UTF-8') : 'Unnamed',
                'length_km' => round((float)$row['length_km'], 3),
                'geojson'   => $row['geojson'],
            ];
        }

        return $streets;
    }

    /**
     * Match business geocode points to their nearest named street within 50m.
     * Uses CROSS JOIN LATERAL with the <-> distance operator for performance.
     *
     * @param array $businessPoints Array of ['lat' => float, 'lon' => float]
     * @return array Indexed by input key: ['street_name' => string, 'distance_m' => float]
     */
    public function matchBusinessesToStreets($businessPoints) {
        if (empty($businessPoints)) return [];

        // Build VALUES list with float-cast coordinates (safe from injection)
        $values = [];
        foreach ($businessPoints as $i => $point) {
            $lon = (float)$point['lon'];
            $lat = (float)$point['lat'];
            $values[] = "({$i}, ST_SetSRID(ST_Point({$lon}, {$lat}), 4326))";
        }

        $sql = "
            WITH business_points AS (
                SELECT * FROM (VALUES " . implode(', ', $values) . ") AS t(idx, geom_4326)
            )
            SELECT
                bp.idx,
                line.name AS street_name,
                ROUND(ST_Distance(ST_Transform(bp.geom_4326, 3857), line.way)::numeric, 2) AS distance_meters
            FROM business_points bp
            CROSS JOIN LATERAL (
                SELECT name, way
                FROM planet_osm_line
                WHERE highway IS NOT NULL
                  AND name IS NOT NULL AND name != ''
                  AND ST_DWithin(ST_Transform(bp.geom_4326, 3857), way, 50)
                ORDER BY way <-> ST_Transform(bp.geom_4326, 3857)
                LIMIT 1
            ) AS line
        ";

        $stmt = $this->pdo->query($sql);

        $results = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[(int)$row['idx']] = [
                'street_name' => $row['street_name'],
                'distance_m'  => (float)$row['distance_meters'],
            ];
        }

        return $results;
    }

    /**
     * Count POIs (shops, amenities, offices, crafts) within a polygon.
     * Lightweight COUNT-only query for card stats.
     *
     * @param array $coords Array of [lat, lng] pairs (EPSG:4326)
     * @return int
     */
    public function getPoiCountInPolygon($coords, $wkt = null) {
        $wkt = $wkt ?? $this->buildClosedWkt($coords);

        $sql = "
            SELECT COUNT(*) AS cnt FROM (
                (
                    SELECT 1
                    FROM planet_osm_point
                    WHERE (shop IS NOT NULL OR amenity IS NOT NULL
                           OR exist(tags, 'office') OR exist(tags, 'craft'))
                      AND ST_Intersects(way, ST_Transform(ST_GeomFromText(:wkt1, 4326), 3857))
                )
                UNION ALL
                (
                    SELECT 1
                    FROM planet_osm_polygon
                    WHERE (shop IS NOT NULL OR amenity IS NOT NULL
                           OR exist(tags, 'office') OR exist(tags, 'craft'))
                      AND ST_Intersects(way, ST_Transform(ST_GeomFromText(:wkt2, 4326), 3857))
                )
            ) sub
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':wkt1' => $wkt, ':wkt2' => $wkt]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)($row['cnt'] ?? 0);
    }

    /**
     * Build a closed WKT polygon string from coordinate pairs.
     */
    private function buildClosedWkt($coords) {
        if (count($coords) < 3) {
            throw new Exception("Polygon must have at least 3 coordinate points");
        }

        // Ensure polygon is closed
        $first = $coords[0];
        $last  = $coords[count($coords) - 1];
        if ($first[0] !== $last[0] || $first[1] !== $last[1]) {
            $coords[] = $first;
        }

        // Build WKT polygon in lng/lat order (EPSG:4326)
        $wktPoints = [];
        foreach ($coords as $c) {
            $wktPoints[] = $c[1] . ' ' . $c[0]; // lng lat
        }
        return 'POLYGON((' . implode(',', $wktPoints) . '))';
    }

    public function close() {
        $this->pdo = null;
    }
}
