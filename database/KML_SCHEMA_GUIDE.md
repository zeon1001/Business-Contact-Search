# KML Database Schema Design Guide

## Overview

This schema provides a comprehensive system for storing, querying, and managing KML (Keyhole Markup Language) files with coordinate structures in your Business Contact Search application.

## Schema Components

### 1. **kml_files** Table
Stores metadata about uploaded KML files and the raw KML content.

**Key Fields:**
- `id` - Primary key
- `name` - Human-readable name
- `filename` - Original uploaded filename
- `raw_kml` - Complete raw KML XML content (LONGTEXT)
- `STATUS` - Processing status: pending → processing → processed → error
- `processed_at` - When the KML was fully processed

**Use Case:** Track all KML uploads, store original file content, and monitor processing status.

---

### 2. **kml_features** Table
Stores individual features (polygons, multipolygons) extracted from KML files.

**Key Fields:**
- `id` - Primary key
- `kml_file_id` - Foreign key to kml_files
- `feature_name` - Name of the feature (e.g., "Downtown District")
- `feature_type` - Type: Polygon, MultiPolygon, Point, LineString
- `geojson_feature` - Complete GeoJSON feature representation (LONGTEXT)
- `geometry` - MySQL native GEOMETRY type for spatial queries
- `bbox_*` - Bounding box coordinates for quick filtering

**Why Two Geometry Formats:**
- **GeoJSON format** - Human-readable, makes it easy to export/share, preserves original structure
- **Geometry type** - MySQL native type, enables fast spatial queries with ST_Contains, ST_Intersects, etc.

**Use Case:** Store individual polygons from a KML, enable efficient spatial queries.

---

### 3. **kml_coordinates** Table
Detailed coordinate storage - each row is one coordinate point in a polygon.

**Key Fields:**
- `kml_feature_id` - Which feature this coordinate belongs to
- `ring_index` - 0 for outer ring, 1+ for inner rings/holes
- `coord_order` - Position in the ring (1, 2, 3, ...)
- `longitude, latitude, elevation` - The actual coordinate values
- `point` - Generated spatial point from lon/lat

**Use Case:**
- Store coordinate array format as shown in your example: `[longitude, latitude, elevation]`
- Allow queries like "get all coordinates for feature 5"
- Spatial indexing on individual points

**Example of how your coordinates are stored:**
```
kml_feature_id | ring_index | coord_order | longitude        | latitude       | elevation
1              | 0          | 1           | -185.19857168... | -36.93103801... | 0
1              | 0          | 2           | -185.19840002... | -36.92870525... | 0
1              | 0          | 3           | -185.20080327... | -36.91467287... | 0
1              | 0          | 4           | -185.19857168... | -36.93103801... | 0  (closing point)
```

---

### 4. **kml_business_mapping** Table
Relationship table linking businesses to KML polygons they fall within.

**Key Fields:**
- `kml_feature_id` - The polygon
- `business_nzbn` - The business ID
- `business_name, business_lat, business_lng` - Denormalized for quick access
- `inside_polygon` - Boolean flag for the containment status
- `verified_at` - When this mapping was verified

**Use Case:**
- Quick lookup: "Which KML regions is business X in?"
- Quick lookup: "Which businesses are in KML region Y?"
- Track verification status

---

### 5. **kml_processing_log** Table
Audit trail for all KML processing tasks.

**Key Fields:**
- `task_type` - parse_kml, extract_coordinates, find_businesses, calculate_stats
- `STATUS` - pending, processing, success, failed
- `records_processed, records_matched` - Counts of what was processed/matched
- `duration_seconds` - How long the task took

**Use Case:** Monitor processing performance, debug failures, audit trail.

---

### 6. **kml_statistics** Table
Aggregate statistics for each KML file.

**Key Fields:**
- `kml_file_id` - Which KML file
- `total_features` - Number of polygons
- `total_coordinates` - Total coordinate points
- `total_businesses_found` - Count of businesses within polygons
- `total_area_sqm` - Total area in square meters
- `min/max_latitude/longitude` - Overall bounds

**Use Case:** Dashboard summaries, quick statistics about each KML file.

---

## How Data Flows Through the System

### Step 1: KML Upload
```
User uploads: downtown_district.kml
↓
INSERT INTO kml_files (name, raw_kml, STATUS='pending')
↓
kml_files.id = 1
```

### Step 2: Parse KML
```
Parse XML from raw_kml
Extract each <Placemark> as a feature
↓
INSERT INTO kml_features (kml_file_id=1, geojson_feature, geometry)
↓
kml_features.id = 1 (for first polygon)
```

### Step 3: Store Coordinates
```
For each coordinate in the polygon:
  INSERT INTO kml_coordinates (
    kml_feature_id=1,
    ring_index=0,
    coord_order=1,
    longitude=-185.198...,
    latitude=-36.931...,
    elevation=0
  )
```

### Step 4: Find Businesses
```
Run spatial query:
SELECT * FROM nzbn_registered_office_address
WHERE ST_Contains(
  (SELECT geometry FROM kml_features WHERE id=1),
  ST_PointFromText(CONCAT('POINT(lng lat)'))
)
↓
Found 247 businesses in this polygon
```

### Step 5: Store Mappings
```
INSERT INTO kml_business_mapping (kml_feature_id=1, business_nzbn, ...)
for each of the 247 businesses found
```

### Step 6: Calculate Statistics
```
INSERT INTO kml_statistics
  total_features = 1
  total_coordinates = 4
  total_businesses_found = 247
  total_area_sqm = 2847530
```

---

## Data Format Examples

### Example 1: Simple Polygon (Triangle)
```json
{
  "type": "Feature",
  "properties": {
    "name": "Downtown District"
  },
  "geometry": {
    "type": "Polygon",
    "coordinates": [
      [
        [-185.19857168197635, -36.93103801511908, 0],
        [-185.1984000205994, -36.92870525446302, 0],
        [-185.20080327987674, -36.914672879318466, 0],
        [-185.19857168197635, -36.93103801511908, 0]  // Closed ring
      ]
    ]
  }
}
```

### Example 2: Polygon with Hole (Donut Shape)
```json
{
  "type": "Polygon",
  "coordinates": [
    [  // Outer ring
      [-185.20, -36.92, 0],
      [-185.19, -36.92, 0],
      [-185.19, -36.93, 0],
      [-185.20, -36.93, 0],
      [-185.20, -36.92, 0]  // Closed
    ],
    [  // Inner ring (hole)
      [-185.198, -36.923, 0],
      [-185.192, -36.923, 0],
      [-185.192, -36.927, 0],
      [-185.198, -36.927, 0],
      [-185.198, -36.923, 0]  // Closed
    ]
  ]
}
```

In the database:
- Outer ring coordinates stored with `ring_index = 0`
- Hole coordinates stored with `ring_index = 1`

### Example 3: MultiPolygon (Multiple Regions)
```json
{
  "type": "MultiPolygon",
  "coordinates": [
    [  // First polygon
      [[lon, lat, elev], [lon, lat, elev], ...]
    ],
    [  // Second polygon
      [[lon, lat, elev], [lon, lat, elev], ...]
    ]
  ]
}
```

Stored as separate `kml_features` rows with same `kml_file_id`.

---

## Spatial Query Examples

### Find All Businesses in a Polygon
```sql
SELECT DISTINCT a.NZBN, a.ENTITYNAME
FROM nzbn_registered_office_address a
WHERE ST_Contains(
  (SELECT geometry FROM kml_features WHERE id = 1),
  ST_PointFromText(CONCAT('POINT(', lat, ' ', lng, ')'))
)
```

### Find Businesses Within 2km of a Polygon
```sql
SELECT DISTINCT a.NZBN, a.ENTITYNAME,
  ST_Distance_Sphere(
    ST_PointFromText(CONCAT('POINT(', lng, ' ', lat, ')')),
    (SELECT ST_Centroid(geometry) FROM kml_features WHERE id = 1)
  ) / 1000 as distance_km
FROM nzbn_registered_office_address a
WHERE ST_Distance_Sphere(
  ST_PointFromText(CONCAT('POINT(', lng, ' ', lat, ')')),
  (SELECT ST_Centroid(geometry) FROM kml_features WHERE id = 1)
) <= 2000
```

### Find Overlapping Polygons
```sql
SELECT f1.id, f2.id
FROM kml_features f1, kml_features f2
WHERE f1.id < f2.id
  AND ST_Intersects(f1.geometry, f2.geometry)
```

---

## Indexes for Performance

The schema includes several strategic indexes:

1. **Spatial Indexes**
   - `SPATIAL INDEX spatial_idx_geometry` on `kml_features.geometry`
   - `SPATIAL INDEX spatial_idx_point` on `kml_coordinates.point`
   - Use: Speed up ST_Contains, ST_Intersects, and other spatial operations

2. **Lookup Indexes**
   - `idx_kml_file_id` on multiple tables
   - `idx_business_nzbn` on kml_business_mapping
   - Use: Fast lookups when joining tables

3. **Range Indexes**
   - `idx_bbox` on kml_features (min/max lat/lng)
   - Use: Quick bounding box filtering before expensive spatial checks

4. **Status/State Indexes**
   - `idx_status` on kml_files and kml_processing_log
   - Use: Filter by processing status

---

## Typical Database Sizes

For a KML file with:
- 10 polygons (regions)
- ~500 coordinates per polygon
- ~10,000 businesses found

**Estimated records:**
- kml_files: 1 row
- kml_features: 10 rows
- kml_coordinates: 5,000 rows (10 × 500)
- kml_business_mapping: 10,000 rows
- kml_statistics: 1 row
- kml_processing_log: 4-6 rows (tracking steps)

**Estimated storage:** ~10-15 MB per KML file

---

## Implementation Priority

1. **Phase 1 (Required)**
   - kml_files table
   - kml_features table
   - kml_coordinates table

2. **Phase 2 (Recommended)**
   - kml_business_mapping table
   - kml_statistics table

3. **Phase 3 (Nice to Have)**
   - kml_processing_log table

---

## Common Operations

### Get All Coordinates for Display on Map
```sql
SELECT longitude, latitude, elevation
FROM kml_coordinates
WHERE kml_feature_id = 1
ORDER BY ring_index, coord_order
```

### Export KML Feature as GeoJSON
```sql
SELECT geojson_feature
FROM kml_features
WHERE id = 1
```

### Get Business Summary for a KML
```sql
SELECT
  COUNT(*) as total_businesses,
  COUNT(CASE WHEN enriched=1 THEN 1 END) as enriched,
  COUNT(DISTINCT industry) as industries
FROM kml_business_mapping
WHERE kml_feature_id = 1
```

---

## Notes

- **Coordinate Order**: GeoJSON typically uses [longitude, latitude], but always verify your KML source
- **Elevation**: Often set to 0 for 2D maps, but preserved for 3D terrain analysis
- **Closing Points**: Polygons must have closing points where first point = last point
- **Performance**: Always filter by bounding box before using expensive ST_Contains operations
- **Backups**: Raw KML is stored in `kml_files.raw_kml` for reconstruction/auditing
