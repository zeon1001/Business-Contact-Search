<?php
/** Read-only audit of plotted business locations against the configured database. */
require_once __DIR__ . '/../app/models/Map.php';
$config = require __DIR__ . '/../config/config.php';
mysqli_report(MYSQLI_REPORT_OFF);
$d = $config['database'];
$db = mysqli_init();
$db->options(MYSQLI_OPT_CONNECT_TIMEOUT, 3);
if (!@$db->real_connect($d['host'], $d['user'], $d['pass'], $d['db'], $d['port'])) {
    fwrite(STDERR, "Database audit unavailable: configured database connection failed.\n");
    exit(2);
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$model = new Map($config);
try {
    foreach ($model->listAll() as $map) {
        $record = $model->getById($map['id']);
        $wkt = $model->kmlSpatialWkt($record['coordinates']);
        $stats = $model->getStatsById($map['id']);
        foreach (['co' => 'getBusinessesInMap', 'gm' => 'getGoogleMapsBusinessesInMap'] as $source => $method) {
            $result = $model->$method($map['id']);
            $expected = $stats[$source === 'co' ? 'business_count' : 'gm_business_count'];
            $keys = [];
            foreach ($result['businesses'] as $business) {
                if (!is_finite($business['lat']) || !is_finite($business['lon']) || abs($business['lat']) > 90 || abs($business['lon']) > 180) {
                    throw new RuntimeException("Invalid coordinate in map {$map['id']}, source $source");
                }
                $keys[$business['id'].'|'.$business['lat'].'|'.$business['lon']] = true;
            }
            if (count($result['businesses']) !== $expected) {
                throw new RuntimeException("Map {$map['id']} $source: expected $expected locations, received ".count($result['businesses']));
            }
            $table = $source === 'co' ? 'nzbn_registered_office_address' : 'google_maps_entities';
            $idColumn = $source === 'co' ? 'NZBN' : 'id';
            $statement = $db->prepare("SELECT $idColumn id,ST_Y(geocode) lat,ST_X(geocode) lon FROM $table WHERE geocode IS NOT NULL AND ST_Intersects(ST_GeomFromText(?),geocode)");
            $statement->bind_param('s', $wkt);
            $statement->execute();
            $rows = $statement->get_result();
            $sourceKeys = [];
            while ($row = $rows->fetch_assoc()) $sourceKeys[$row['id'].'|'.(float)$row['lat'].'|'.(float)$row['lon']] = true;
            $statement->close();
            if (array_diff_key($sourceKeys, $keys) || array_diff_key($keys, $sourceKeys)) {
                throw new RuntimeException("Business location mismatch in map {$map['id']}, source $source");
            }
            printf("PASS map %d %s: %d source rows, %d business locations.\n", $map['id'], $source, $expected, count($keys));
        }
    }
} finally {
    $model->close();
    $db->close();
}
