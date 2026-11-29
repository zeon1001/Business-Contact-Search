<?php
/**
 * API endpoint: POST /api/config/test-osm
 * Tests PostgreSQL/PostGIS connection with provided credentials.
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $host = $input['host'] ?? 'localhost';
    $port = (int)($input['port'] ?? 5432);
    $user = $input['user'] ?? '';
    $pass = $input['pass'] ?? '';
    $db   = $input['db'] ?? 'gis';

    // If password is masked, use existing config value
    if (is_string($pass) && str_starts_with($pass, '*')) {
        $config = require __DIR__ . '/../../../config/bootstrap.php';
        $pass = $config['osm']['pass'] ?? '';
    }

    $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s;connect_timeout=5', $host, $port, $db);
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 5,
    ]);

    $version = $pdo->query("SELECT version()")->fetchColumn();
    $postgis = $pdo->query("SELECT PostGIS_Version()")->fetchColumn();
    // Verify the data and read permissions used by road and place statistics.
    // LIMIT 0 checks required tables/columns without scanning the OSM dataset.
    $pdo->exec('SET statement_timeout = 5000');
    $pdo->query('SELECT name, highway, way FROM planet_osm_line LIMIT 0');
    foreach (['planet_osm_point', 'planet_osm_polygon'] as $table) {
        $pdo->query('SELECT shop, amenity, tags, way FROM ' . $table . ' LIMIT 0');
    }
    $pdo = null;

    echo json_encode([
        'success' => true,
        'connected' => true,
        'version' => 'PostgreSQL ' . explode(' ', $version)[1] . ' / PostGIS ' . $postgis,
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => true,
        'connected' => false,
        'error' => $e->getMessage(),
    ]);
}
