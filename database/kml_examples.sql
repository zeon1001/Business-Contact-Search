/**
 * KML Storage Examples - Data Insertion and Query Examples
 * Shows how to store and retrieve KML files with their coordinate structures
 */

-- ============================================================================
-- EXAMPLE 1: Inserting a KML File (with raw KML)
-- ============================================================================

/*
Assume you have this KML structure:

<?xml version="1.0" encoding="UTF-8"?>
<kml xmlns="http://www.opengis.net/kml/2.2">
  <Document>
    <Placemark>
      <name>Downtown District Expansion</name>
      <description>Core downtown business area</description>
      <Polygon>
        <outerBoundaryIs>
          <LinearRing>
            <coordinates>
              -185.19857168197635,-36.93103801511908,0
              -185.1984000205994,-36.92870525446302,0
              -185.20080327987674,-36.914672879318466,0
              -185.19857168197635,-36.93103801511908,0
            </coordinates>
          </LinearRing>
        </outerBoundaryIs>
      </Polygon>
    </Placemark>
  </Document>
</kml>
*/

-- Insert the KML file record
INSERT INTO kml_files (
    name,
    description,
    filename,
    file_path,
    file_size,
    raw_kml,
    project_name,
    STATUS
) VALUES (
    'Downtown District Expansion',
    'Core downtown business area for expansion planning',
    'downtown_district_2026.kml',
    '/uploads/kml/downtown_district_2026.kml',
    15240,
    '<?xml version="1.0" encoding="UTF-8"?>
<kml xmlns="http://www.opengis.net/kml/2.2">
  <Document>
    <Placemark>
      <name>Downtown District Expansion</name>
      <description>Core downtown business area</description>
      <Polygon>
        <outerBoundaryIs>
          <LinearRing>
            <coordinates>
              -185.19857168197635,-36.93103801511908,0
              -185.1984000205994,-36.92870525446302,0
              -185.20080327987674,-36.914672879318466,0
              -185.19857168197635,-36.93103801511908,0
            </coordinates>
          </LinearRing>
        </outerBoundaryIs>
      </Polygon>
    </Placemark>
  </Document>
</kml>',
    'Q1 2026 Expansion',
    'processed'
);

-- Get the inserted KML file ID (let's assume it's 1)
-- SELECT LAST_INSERT_ID(); -- Returns: 1


-- ============================================================================
-- EXAMPLE 2: Inserting KML Features (Polygons with GeoJSON)
-- ============================================================================

/*
After parsing the KML, extract the polygon feature and store it as:
- GeoJSON Feature
- MySQL Geometry Type
- Bounding box coordinates
*/

INSERT INTO kml_features (
    kml_file_id,
    feature_name,
    feature_type,
    geojson_feature,
    bbox_min_lat,
    bbox_max_lat,
    bbox_min_lng,
    bbox_max_lng,
    geometry
) VALUES (
    1,
    'Downtown District Expansion',
    'Polygon',
    '{"type":"Feature","properties":{"name":"Downtown District Expansion","description":"Core downtown business area"},"geometry":{"type":"Polygon","coordinates":[[[-185.19857168197635,-36.93103801511908,0],[-185.1984000205994,-36.92870525446302,0],[-185.20080327987674,-36.914672879318466,0],[-185.19857168197635,-36.93103801511908,0]]]}}',
    -36.93103801511908,
    -36.914672879318466,
    -185.20080327987674,
    -185.1984000205994,
    ST_PolygonFromText('POLYGON((-185.19857168197635 -36.93103801511908, -185.1984000205994 -36.92870525446302, -185.20080327987674 -36.914672879318466, -185.19857168197635 -36.93103801511908))')
);

-- Get the inserted feature ID (let's assume it's 1)
-- SELECT LAST_INSERT_ID(); -- Returns: 1


-- ============================================================================
-- EXAMPLE 3: Inserting Individual Coordinates
-- ============================================================================

/*
For detailed coordinate tracking, insert each point from the polygon
This allows for queries like "what is coordinate #5 of feature 1?"
*/

INSERT INTO kml_coordinates (
    kml_feature_id,
    ring_index,
    coord_order,
    longitude,
    latitude,
    elevation
) VALUES
-- First set of coordinates (outer ring, point 1)
(1, 0, 1, -185.19857168197635, -36.93103801511908, 0),
-- Second set of coordinates (outer ring, point 2)
(1, 0, 2, -185.1984000205994, -36.92870525446302, 0),
-- Third set of coordinates (outer ring, point 3)
(1, 0, 3, -185.20080327987674, -36.914672879318466, 0),
-- Closing point (same as first, completing the ring)
(1, 0, 4, -185.19857168197635, -36.93103801511908, 0);


-- ============================================================================
-- EXAMPLE 4: Finding Businesses Within KML Polygons
-- ============================================================================

/*
Query to find all businesses that fall within the KML polygon
Uses MySQL spatial functions for efficient point-in-polygon queries
*/

-- Find all businesses within KML feature ID 1
SELECT
    a.NZBN,
    a.ENTITYNAME,
    a.ADDRESS1,
    a.geocode,
    ST_X(ST_GeomFromText(CONCAT('POINT(', lat_part, ' ', lng_part, ')'))) as lng,
    ST_Y(ST_GeomFromText(CONCAT('POINT(', lat_part, ' ', lng_part, ')'))) as lat,
    ST_Contains(
        (SELECT geometry FROM kml_features WHERE id = 1),
        ST_PointFromText(CONCAT('POINT(', lat_part, ' ', lng_part, ')'))
    ) as inside_polygon
FROM (
    -- Extract lat/lng from geocode column
    SELECT
        NZBN,
        ENTITYNAME,
        ADDRESS1,
        geocode,
        CAST(SUBSTRING_INDEX(geocode, ',', 1) AS DECIMAL(10, 8)) as lat_part,
        CAST(SUBSTRING_INDEX(geocode, ',', -1) AS DECIMAL(11, 8)) as lng_part
    FROM nzbn_registered_office_address
    WHERE geocode IS NOT NULL AND geocode <> '' AND geocode <> 'N/A'
) a
WHERE ST_Contains(
    (SELECT geometry FROM kml_features WHERE id = 1),
    ST_PointFromText(CONCAT('POINT(', lng_part, ' ', lat_part, ')'))
);


-- ============================================================================
-- EXAMPLE 5: Store Business-KML Mappings
-- ============================================================================

/*
After finding businesses within polygons, store the mapping for quick reference
*/

INSERT INTO kml_business_mapping (
    kml_feature_id,
    business_nzbn,
    business_name,
    business_lat,
    business_lng,
    inside_polygon,
    verified_at
)
SELECT
    1 as kml_feature_id,
    a.NZBN,
    a.ENTITYNAME,
    CAST(SUBSTRING_INDEX(a.geocode, ',', 1) AS DECIMAL(10, 8)) as lat,
    CAST(SUBSTRING_INDEX(a.geocode, ',', -1) AS DECIMAL(11, 8)) as lng,
    1 as inside_polygon,
    NOW()
FROM nzbn_registered_office_address a
WHERE ST_Contains(
    (SELECT geometry FROM kml_features WHERE id = 1),
    ST_PointFromText(
        CONCAT('POINT(',
            CAST(SUBSTRING_INDEX(a.geocode, ',', -1) AS DECIMAL(11, 8)),
            ' ',
            CAST(SUBSTRING_INDEX(a.geocode, ',', 1) AS DECIMAL(10, 8)),
        ')')
    )
)
ON DUPLICATE KEY UPDATE verified_at = NOW();


-- ============================================================================
-- EXAMPLE 6: Calculate KML Statistics
-- ============================================================================

/*
Calculate and store statistics about the KML file
including feature counts, area, and bounds
*/

INSERT INTO kml_statistics (
    kml_file_id,
    total_features,
    total_coordinates,
    total_businesses_found,
    min_latitude,
    max_latitude,
    min_longitude,
    max_longitude,
    calculated_at
)
SELECT
    1 as kml_file_id,
    (SELECT COUNT(*) FROM kml_features WHERE kml_file_id = 1) as total_features,
    (SELECT COUNT(*) FROM kml_coordinates WHERE kml_feature_id IN (
        SELECT id FROM kml_features WHERE kml_file_id = 1
    )) as total_coordinates,
    (SELECT COUNT(*) FROM kml_business_mapping WHERE kml_feature_id IN (
        SELECT id FROM kml_features WHERE kml_file_id = 1
    )) as total_businesses_found,
    (SELECT MIN(bbox_min_lat) FROM kml_features WHERE kml_file_id = 1) as min_lat,
    (SELECT MAX(bbox_max_lat) FROM kml_features WHERE kml_file_id = 1) as max_lat,
    (SELECT MIN(bbox_min_lng) FROM kml_features WHERE kml_file_id = 1) as min_lng,
    (SELECT MAX(bbox_max_lng) FROM kml_features WHERE kml_file_id = 1) as max_lng,
    NOW()
ON DUPLICATE KEY UPDATE
    calculated_at = NOW();


-- ============================================================================
-- EXAMPLE 7: Retrieve Businesses for a KML with their enrichment data
-- ============================================================================

/*
Get all businesses within a KML polygon along with enrichment data
*/

SELECT
    kbm.business_nzbn,
    kbm.business_name,
    kbm.business_lat,
    kbm.business_lng,
    w.Summary as business_description,
    w.Logo as logo_binary,
    wdl.PRIMARY_EMAIL,
    wdl.SENIOR_CONTACT,
    kbm.created_at as added_to_kml,
    kbm.verified_at
FROM kml_business_mapping kbm
LEFT JOIN WebsiteDownload w ON kbm.business_nzbn = w.NZBN
LEFT JOIN WebsiteDownloadLead wdl ON w.NZBN = wdl.NZBN
WHERE kbm.kml_feature_id = 1
  AND kbm.inside_polygon = TRUE
ORDER BY kbm.business_name;


-- ============================================================================
-- EXAMPLE 8: Query KML Coordinates as GeoJSON
-- ============================================================================

/*
Retrieve all coordinates for a feature in GeoJSON format
*/

SELECT
    JSON_OBJECT(
        'type', 'Feature',
        'properties', JSON_OBJECT(
            'name', (SELECT feature_name FROM kml_features WHERE id = 1),
            'type', (SELECT feature_type FROM kml_features WHERE id = 1)
        ),
        'geometry', JSON_OBJECT(
            'type', 'Polygon',
            'coordinates', JSON_ARRAYAGG(
                JSON_ARRAY(longitude, latitude, elevation)
            )
        )
    ) as geojson
FROM kml_coordinates
WHERE kml_feature_id = 1
  AND ring_index = 0
ORDER BY coord_order;


-- ============================================================================
-- EXAMPLE 9: List all KML files with their stats
-- ============================================================================

SELECT
    kf.id,
    kf.name,
    kf.project_name,
    kf.STATUS,
    ks.total_features,
    ks.total_businesses_found,
    ks.total_coordinates,
    ROUND(ks.total_area_sqm / 1000000, 2) as area_sq_km,
    kf.created_at,
    kf.processed_at,
    DATEDIFF(kf.processed_at, kf.created_at) as days_to_process
FROM kml_files kf
LEFT JOIN kml_statistics ks ON kf.id = ks.kml_file_id
ORDER BY kf.created_at DESC;


-- ============================================================================
-- EXAMPLE 10: Complex Query - Find businesses in multiple KML regions
-- ============================================================================

/*
Find businesses that are in an enrichment queue and within any KML polygon
*/

SELECT DISTINCT
    a.NZBN,
    a.ENTITYNAME,
    a.ADDRESS1,
    GROUP_CONCAT(DISTINCT kf.name SEPARATOR ', ') as kml_regions,
    COUNT(DISTINCT kf.id) as region_count,
    w.Summary,
    w.Logo
FROM nzbn_registered_office_address a
INNER JOIN kml_business_mapping kbm ON a.NZBN = kbm.business_nzbn
INNER JOIN kml_features kf ON kbm.kml_feature_id = kf.id
LEFT JOIN WebsiteDownload w ON a.NZBN = w.NZBN
WHERE kbm.inside_polygon = TRUE
  AND kf.kml_file_id IN (
      SELECT id FROM kml_files WHERE STATUS = 'processed'
  )
GROUP BY a.NZBN, a.ENTITYNAME, a.ADDRESS1
HAVING region_count > 0
ORDER BY a.ENTITYNAME;


-- ============================================================================
-- EXAMPLE 11: Spatial Query - Find KML regions near a business
-- ============================================================================

/*
Find all KML regions within 5km of a specific business
Uses ST_Distance for geographic distance calculation
*/

SELECT
    kf.id as feature_id,
    kf.feature_name,
    kf.feature_type,
    ST_Distance_Sphere(
        ST_PointFromText('POINT(-185.19857168197635 -36.93103801511908)'),
        ST_Centroid(kf.geometry)
    ) / 1000 as distance_km
FROM kml_features kf
WHERE ST_Distance_Sphere(
    ST_PointFromText('POINT(-185.19857168197635 -36.93103801511908)'),
    ST_Centroid(kf.geometry)
) <= 5000
ORDER BY distance_km;
