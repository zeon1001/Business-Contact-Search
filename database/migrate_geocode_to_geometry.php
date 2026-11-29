<?php
/**
 * Migration: Replace nzbn_registered_office_address.geocode VARCHAR
 * with a fresh GEOMETRY column. All existing geocode data is discarded —
 * re-geocode via the Data Enrichment UI after running this script.
 *
 * Run:  php database/migrate_geocode_to_geometry.php
 *
 * Steps:
 *   1. Drop geocode_new column if left over from a previous attempt
 *   2. Drop old geocode column (VARCHAR or whatever state it's in)
 *   3. Add fresh geocode GEOMETRY NULL column
 *   4. Ensure geocode_failed TINYINT(1) column exists, reset all rows to 0
 *   5. Try adding SPATIAL INDEX on geocode
 *   6. Add INDEX on geocode_failed
 */

$config = require __DIR__ . '/../config/config.php';

$mysqli = new mysqli(
    $config['database']['host'],
    $config['database']['user'],
    $config['database']['pass'],
    $config['database']['db'],
    $config['database']['port']
);

if ($mysqli->connect_errno) {
    die("Connection failed: " . $mysqli->connect_error . "\n");
}

$db = $config['database']['db'];

function columnExists($mysqli, $db, $table, $column) {
    $r = $mysqli->query("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = '$db' AND TABLE_NAME = '$table' AND COLUMN_NAME = '$column'");
    return $r && $r->num_rows > 0;
}

function indexExists($mysqli, $table, $keyName) {
    $r = $mysqli->query("SHOW INDEX FROM $table WHERE Key_name = '$keyName'");
    return $r && $r->num_rows > 0;
}

$r = $mysqli->query("SELECT COUNT(*) as c FROM nzbn_registered_office_address");
$totalRows = (int)$r->fetch_assoc()['c'];
echo "Total rows in table: $totalRows\n\n";

// --- Step 1: Drop geocode_new if left over from previous attempt ---
echo "Step 1: Cleaning up leftover geocode_new column...\n";
if (columnExists($mysqli, $db, 'nzbn_registered_office_address', 'geocode_new')) {
    if (!$mysqli->query("ALTER TABLE nzbn_registered_office_address DROP COLUMN geocode_new")) {
        die("  Failed to drop geocode_new: " . $mysqli->error . "\n");
    }
    echo "  Dropped geocode_new.\n";
} else {
    echo "  Not present, skipping.\n";
}

// --- Step 2: Drop old geocode column ---
echo "Step 2: Dropping old geocode column...\n";
if (columnExists($mysqli, $db, 'nzbn_registered_office_address', 'geocode')) {
    // Drop spatial index first if it exists (prevents ALTER error)
    if (indexExists($mysqli, 'nzbn_registered_office_address', 'spatial_idx_geocode')) {
        $mysqli->query("ALTER TABLE nzbn_registered_office_address DROP INDEX spatial_idx_geocode");
        echo "  Dropped existing spatial index.\n";
    }
    if (!$mysqli->query("ALTER TABLE nzbn_registered_office_address DROP COLUMN geocode")) {
        die("  Failed to drop geocode: " . $mysqli->error . "\n");
    }
    echo "  Dropped.\n";
} else {
    echo "  Not present, skipping.\n";
}

// --- Step 3: Add fresh GEOMETRY column ---
echo "Step 3: Adding geocode GEOMETRY column...\n";
if (!$mysqli->query("ALTER TABLE nzbn_registered_office_address ADD COLUMN geocode GEOMETRY NULL DEFAULT NULL")) {
    die("  Failed to add geocode column: " . $mysqli->error . "\n");
}
echo "  Added.\n";

// --- Step 4: Ensure geocode_failed column exists and reset all to 0 ---
echo "Step 4: Setting up geocode_failed column...\n";
if (!columnExists($mysqli, $db, 'nzbn_registered_office_address', 'geocode_failed')) {
    if (!$mysqli->query("ALTER TABLE nzbn_registered_office_address ADD COLUMN geocode_failed TINYINT(1) NOT NULL DEFAULT 0")) {
        die("  Failed to add geocode_failed column: " . $mysqli->error . "\n");
    }
    echo "  Column added.\n";
} else {
    echo "  Column already exists.\n";
    echo "  Resetting all rows to geocode_failed = 0...\n";
    if (!$mysqli->query("UPDATE nzbn_registered_office_address SET geocode_failed = 0 WHERE geocode_failed != 0")) {
        die("  Failed to reset geocode_failed: " . $mysqli->error . "\n");
    }
    echo "  Reset $mysqli->affected_rows rows.\n";
}

// --- Step 5: Try adding SPATIAL INDEX ---
echo "Step 5: Adding SPATIAL INDEX...\n";
$r = $mysqli->query("SELECT VERSION() as v");
$mysqlVersion = $r->fetch_assoc()['v'];
echo "  MySQL version: $mysqlVersion\n";

if (@$mysqli->query("ALTER TABLE nzbn_registered_office_address ADD SPATIAL INDEX spatial_idx_geocode (geocode)")) {
    echo "  Spatial index added.\n";
} else {
    echo "  Spatial index skipped: " . $mysqli->error . "\n";
    echo "  MySQL < 8.0.13 requires NOT NULL for spatial indexes.\n";
    echo "  Queries will still work, just without spatial index optimization.\n";
}

// --- Step 6: Add index on geocode_failed ---
echo "Step 6: Adding INDEX on geocode_failed...\n";
if (indexExists($mysqli, 'nzbn_registered_office_address', 'idx_geocode_failed')) {
    echo "  Index already exists, skipping.\n";
} else if (!$mysqli->query("ALTER TABLE nzbn_registered_office_address ADD INDEX idx_geocode_failed (geocode_failed)")) {
    echo "  WARNING: Failed to add index: " . $mysqli->error . "\n";
} else {
    echo "  Index added.\n";
}

echo "\n=== Migration complete ===\n";
echo "All $totalRows rows now have geocode = NULL, geocode_failed = 0 (pending).\n";
echo "Use the Data Enrichment geocoding tool to re-geocode all businesses.\n";

$mysqli->close();
