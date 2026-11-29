/**
 * Business Contact Search - KML Storage Schema
 * Database: penrosebusinesslists
 *
 * This schema stores KML files with their coordinate structures
 * Supports polygon boundaries from KML files and point-in-polygon queries
 */

-- ============================================================================
-- KML FILES TABLE
-- Stores metadata about uploaded KML files
-- ============================================================================
CREATE TABLE IF NOT EXISTS kml_files (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    filename VARCHAR(255) NOT NULL UNIQUE,
    file_path VARCHAR(500) NOT NULL,
    file_size INT NOT NULL,
    raw_kml LONGTEXT NOT NULL,

    -- Metadata
    uploaded_by INT,
    project_name VARCHAR(255),

    -- Tracking
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    processed_at TIMESTAMP NULL,

    STATUS ENUM('pending', 'processing', 'processed', 'error') DEFAULT 'pending',
    error_message TEXT,

    INDEX idx_status (STATUS),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- KML FEATURES TABLE
-- Stores individual features (polygons, multipolygons) from KML files
-- ============================================================================
CREATE TABLE IF NOT EXISTS kml_features (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kml_file_id INT NOT NULL,

    -- Feature identification
    feature_name VARCHAR(255),
    feature_type ENUM('Polygon', 'MultiPolygon', 'Point', 'LineString') DEFAULT 'Polygon',

    -- GeoJSON representation (full feature)
    geojson_feature LONGTEXT NOT NULL,

    -- Bounding box for quick spatial filtering
    bbox_min_lat DECIMAL(10, 8) NOT NULL,
    bbox_max_lat DECIMAL(10, 8) NOT NULL,
    bbox_min_lng DECIMAL(11, 8) NOT NULL,
    bbox_max_lng DECIMAL(11, 8) NOT NULL,

    -- MySQL native geometry type for efficient spatial queries
    geometry GEOMETRY NOT NULL,

    -- Metadata
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (kml_file_id) REFERENCES kml_files(id) ON DELETE CASCADE,
    SPATIAL INDEX spatial_idx_geometry (geometry),
    INDEX idx_kml_file_id (kml_file_id),
    INDEX idx_feature_type (feature_type),
    INDEX idx_bbox (bbox_min_lat, bbox_max_lat, bbox_min_lng, bbox_max_lng)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- KML COORDINATES TABLE
-- Stores coordinate arrays from polygons (detailed coordinate storage)
-- Each row represents one coordinate point in a polygon ring
-- ============================================================================
CREATE TABLE IF NOT EXISTS kml_coordinates (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    kml_feature_id INT NOT NULL,

    -- Ring index (0 = outer ring, 1+ = inner rings/holes)
    ring_index INT DEFAULT 0,

    -- Coordinate order within ring
    coord_order INT NOT NULL,

    -- Coordinate values
    longitude DECIMAL(11, 8) NOT NULL,
    latitude DECIMAL(10, 8) NOT NULL,
    elevation DECIMAL(10, 2),

    -- GeoJSON point representation
    point GEOMETRY GENERATED ALWAYS AS (ST_PointFromText(CONCAT('POINT(', longitude, ' ', latitude, ')'))) STORED,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (kml_feature_id) REFERENCES kml_features(id) ON DELETE CASCADE,
    INDEX idx_feature_id (kml_feature_id),
    INDEX idx_ring_coord (kml_feature_id, ring_index, coord_order),
    SPATIAL INDEX spatial_idx_point (point)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- KML BUSINESSES RELATIONSHIP TABLE
-- Tracks which businesses fall within which KML polygon boundaries
-- ============================================================================
CREATE TABLE IF NOT EXISTS kml_business_mapping (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kml_feature_id INT NOT NULL,
    business_nzbn VARCHAR(50) NOT NULL,

    -- Store original business data for quick access
    business_name VARCHAR(255),
    business_lat DECIMAL(10, 8),
    business_lng DECIMAL(11, 8),

    -- Verification status
    inside_polygon BOOLEAN DEFAULT TRUE,
    verified_at TIMESTAMP NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (kml_feature_id) REFERENCES kml_features(id) ON DELETE CASCADE,
    FOREIGN KEY (business_nzbn) REFERENCES nzbn_registered_office_address(NZBN),
    INDEX idx_kml_feature_id (kml_feature_id),
    INDEX idx_business_nzbn (business_nzbn),
    INDEX idx_inside_polygon (inside_polygon),
    UNIQUE KEY unique_mapping (kml_feature_id, business_nzbn)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- KML PROCESSING LOG TABLE
-- Tracks KML processing tasks and results
-- ============================================================================
CREATE TABLE IF NOT EXISTS kml_processing_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kml_file_id INT NOT NULL,

    -- Processing details
    task_type ENUM('parse_kml', 'extract_coordinates', 'find_businesses', 'calculate_stats') NOT NULL,
    status ENUM('pending', 'processing', 'success', 'failed') DEFAULT 'pending',

    -- Results
    records_processed INT DEFAULT 0,
    records_matched INT DEFAULT 0,
    error_message TEXT,

    -- Timing
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    duration_seconds INT,

    FOREIGN KEY (kml_file_id) REFERENCES kml_files(id) ON DELETE CASCADE,
    INDEX idx_kml_file_id (kml_file_id),
    INDEX idx_status (STATUS),
    INDEX idx_created_at (started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- KML STATISTICS TABLE
-- Stores aggregate statistics for each KML file
-- ============================================================================
CREATE TABLE IF NOT EXISTS kml_statistics (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kml_file_id INT NOT NULL UNIQUE,

    -- Counts
    total_features INT DEFAULT 0,
    total_coordinates INT DEFAULT 0,
    total_businesses_found INT DEFAULT 0,
    total_businesses_enriched INT DEFAULT 0,

    -- Area calculations (in square meters for polygons)
    total_area_sqm DECIMAL(15, 2),

    -- Bounds
    min_latitude DECIMAL(10, 8),
    max_latitude DECIMAL(10, 8),
    min_longitude DECIMAL(11, 8),
    max_longitude DECIMAL(11, 8),

    -- Last update
    calculated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (kml_file_id) REFERENCES kml_files(id) ON DELETE CASCADE,
    INDEX idx_calculated_at (calculated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
