<?php
require_once __DIR__ . '/../app/models/ContainerSettings.php';
function containerCheck($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
}
$root = sys_get_temp_dir() . '/container-settings-' . bin2hex(random_bytes(8));
mkdir($root, 0700);
putenv('APP_CONTAINER=1');
putenv('APP_SETTINGS_FILE=' . $root . '/settings.json');
putenv('DB_PASSWORD=database-test-value');
putenv('BROWSER_TOKEN=browser-test-value');
try {
    $config = require __DIR__ . '/../config/bootstrap.php';
    containerCheck($config['database']['host'] === 'database' && $config['database']['pass'] === 'database-test-value', 'Use Docker DNS and environment credentials without local config.');
    containerCheck($config['map']['local_tile_url'] === '/tiles/{z}/{x}/{y}.png', 'Use browser-reachable same-origin tiles.');
    containerCheck($config['website_download']['download_path'] === $config['website_enrichment']['website_dir'], 'Downloads and enrichment must use the same persistent directory.');
    $config['apollo']['apikey'] = 'saved-integration-test-value';
    $config['llm']['providers'] = [['name'=>'Example', 'token'=>'token-test-value']];
    ContainerSettings::save($config);
    $loaded = ContainerSettings::load();
    containerCheck($loaded['apollo']['apikey'] === $config['apollo']['apikey'], 'Settings must survive a new load.');
    $config['llm']['providers'] = [];
    ContainerSettings::save($config);
    containerCheck(ContainerSettings::load()['llm']['providers'] === [], 'Removing all providers must persist.');
    containerCheck(count(glob($root . '/.settings-*')) === 0, 'Atomic writes must clean up temporary files.');
    file_put_contents(ContainerSettings::path(), '{broken');
    try { ContainerSettings::load(); throw new LogicException('Broken settings accepted'); }
    catch (JsonException $expected) {}
    echo "PASS: container defaults, environment credentials, bootstrap, durable Settings, provider removal, and invalid JSON.\n";
} finally {
    if (is_file(ContainerSettings::path())) unlink(ContainerSettings::path());
    rmdir($root);
    foreach (['APP_CONTAINER','APP_SETTINGS_FILE','DB_PASSWORD','BROWSER_TOKEN'] as $name) putenv($name);
}
