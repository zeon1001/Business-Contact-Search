<?php
// Explicit, repeatable additive initialization. No application data is bundled.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$config = require '/var/www/html/config/bootstrap.php';
require_once '/var/www/html/app/models/SchemaUpdater.php';
$db = $config['database'];
$connection = new mysqli($db['host'], $db['user'], $db['pass'], $db['db'], $db['port']);
$connection->set_charset('utf8mb4');
$root = '/var/www/html/database/';
$result = (new SchemaUpdater($connection))->run(array_map(static function ($name) use ($root) {
    return $root . $name;
}, ['schema_application.sql', 'schema_business_matches.sql', 'schema_page_sessions.sql', 'schema_managed_businesses.sql', 'schema_business_social_media.sql']));
echo json_encode($result, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n";
exit($result['success'] ? 0 : 1);
