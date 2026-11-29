<?php
header('Content-Type: application/json');

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../models/PageSession.php';

    // === Server Information ===
    $hostname = gethostname() ?: 'Unknown';

    // IPv4
    $ipv4 = trim(shell_exec("hostname -I 2>/dev/null | awk '{print \$1}'") ?? '');
    if (empty($ipv4)) $ipv4 = 'N/A';

    // IPv6
    $ipv6 = trim(shell_exec("ip -6 addr show scope global 2>/dev/null | grep inet6 | awk '{print \$2}' | cut -d/ -f1 | head -1") ?? '');
    if (empty($ipv6)) $ipv6 = 'N/A';

    // Operating System
    $os_name = 'Linux';
    $os_id = 'linux';
    if (is_readable('/etc/os-release')) {
        $os_release = parse_ini_file('/etc/os-release');
        $os_name = $os_release['PRETTY_NAME'] ?? 'Linux';
        $os_id = strtolower($os_release['ID'] ?? 'linux');
    }

    // CPU info
    $cpu_model = 'Unknown';
    $cpu_manufacturer = 'unknown';
    if (is_readable('/proc/cpuinfo')) {
        $cpuinfo = file_get_contents('/proc/cpuinfo');
        if (preg_match('/model name\s*:\s*(.+)/i', $cpuinfo, $m)) {
            $cpu_model = trim($m[1]);
        }
    }
    if (stripos($cpu_model, 'AMD') !== false) {
        $cpu_manufacturer = 'amd';
    } elseif (stripos($cpu_model, 'Intel') !== false || stripos($cpu_model, 'Xeon') !== false) {
        $cpu_manufacturer = 'intel';
    } elseif (stripos($cpu_model, 'ARM') !== false || stripos($cpu_model, 'aarch') !== false) {
        $cpu_manufacturer = 'arm';
    }

    $cpu_count = (int) trim(shell_exec('nproc 2>/dev/null') ?? '1') ?: 1;

    // === Database Information ===
    $mysqli = new mysqli(
        $config['database']['host'],
        $config['database']['user'],
        $config['database']['pass'],
        $config['database']['db'],
        $config['database']['port'] ?? 3306
    );
    if ($mysqli->connect_errno) {
        throw new Exception("Database connection failed: " . $mysqli->connect_error);
    }

    // Detect MySQL vs MariaDB
    $version_result = $mysqli->query(PageSession::sqlPrefix() . "SELECT VERSION() as v");
    $db_version = $version_result->fetch_assoc()['v'];
    $is_mariadb = (stripos($db_version, 'mariadb') !== false);
    $db_software = $is_mariadb ? 'MariaDB' : 'MySQL';
    $db_logo = $is_mariadb ? 'mariadb' : 'mysql';

    // Total records across main tables
    $total_records = 0;
    $tables_to_count = ['nzbn_registered_office_address', 'google_maps_entities'];
    foreach ($tables_to_count as $table) {
        $r = $mysqli->query(PageSession::sqlPrefix() . "SELECT COUNT(*) as cnt FROM `" . $mysqli->real_escape_string($table) . "`");
        if ($r) {
            $total_records += (int) $r->fetch_assoc()['cnt'];
        }
    }

    // Total database size from information_schema
    $db_name_escaped = $mysqli->real_escape_string($config['database']['db']);
    $size_result = $mysqli->query(PageSession::sqlPrefix() . "
        SELECT SUM(data_length + index_length) as total_bytes
        FROM information_schema.tables
        WHERE table_schema = '{$db_name_escaped}'
    ");
    $db_size_bytes = (int) ($size_result->fetch_assoc()['total_bytes'] ?? 0);

    // === Database Process Information ===
    $db_name = $config['database']['db'];
    $process_count = 0;
    $slow_query_count = 0;  // queries running > 10s
    $zombie_timeout = (int)($config['database']['zombie_query_timeout'] ?? 180);

    $proc_result = $mysqli->query("SHOW FULL PROCESSLIST");
    if ($proc_result) {
        while ($proc_row = $proc_result->fetch_assoc()) {
            if (strcasecmp($proc_row['db'] ?? '', $db_name) !== 0) continue;
            // 'Query' = text-protocol queries, 'Execute' = prepared-statement execution
            $cmd = $proc_row['Command'] ?? '';
            if (strcasecmp($cmd, 'Query') !== 0 && strcasecmp($cmd, 'Execute') !== 0) continue;

            $process_count++;

            if ((int)($proc_row['Time'] ?? 0) > 10) {
                $slow_query_count++;
            }
        }
        $proc_result->free();
    }

    $mysqli->close();

    // === Storage Information ===
    require_once __DIR__ . '/../../models/FilesystemUsage.php';
    $app_root = dirname(__DIR__, 3);
    $data_path = $config['website_download']['download_path'] ?? $app_root . '/data/website-downloads';
    $data_path = realpath($data_path) ?: $data_path;
    $storage_paths = [
        'downloaded_websites' => [$data_path],
        'business_images' => [
            $app_root . '/data/website-media',
            $app_root . '/data/managed-businesses/logos',
            $app_root . '/data/managed-businesses/favicons',
            $config['upload']['logo_dir'] ?? $app_root . '/uploads/logos',
        ],
        'note_attachments' => [$app_root . '/data/managed-businesses/attachments'],
        'database_backups' => [$app_root . '/data/database-backups'],
        'schema_exports' => [$app_root . '/database/schema-exports'],
    ];
    $storage_categories = [];
    $excluded_paths = [$app_root . '/data'];
    foreach ($storage_paths as $key => $paths) {
        $usage = FilesystemUsage::measure($paths);
        $usage['size_human'] = formatSize($usage['size_bytes']);
        $storage_categories[$key] = $usage;
        $excluded_paths = array_merge($excluded_paths, $paths);
    }
    $app_usage = FilesystemUsage::measure([$app_root], $excluded_paths);
    $app_size_bytes = $app_usage['size_bytes'];
    $data_size_bytes = $storage_categories['downloaded_websites']['size_bytes'];

    echo json_encode([
        'success' => true,
        'server' => [
            'hostname' => $hostname,
            'ipv4' => $ipv4,
            'ipv6' => $ipv6,
            'os' => ['name' => $os_name, 'logo' => $os_id],
            'cpu' => [
                'model' => $cpu_model,
                'manufacturer' => $cpu_manufacturer,
                'count' => $cpu_count,
            ],
        ],
        'database' => [
            'software' => $db_software,
            'version' => $db_version,
            'logo' => $db_logo,
            'total_records' => $total_records,
            'total_size_bytes' => $db_size_bytes,
            'total_size_human' => formatSize($db_size_bytes),
            'active_queries' => $process_count,
            'slow_queries' => $slow_query_count,
            'zombie_timeout' => $zombie_timeout,
        ],
        'storage' => [
            'app_size_bytes' => $app_size_bytes,
            'app_size_human' => formatSize($app_size_bytes),
            'data_size_bytes' => $data_size_bytes,
            'data_size_human' => formatSize($data_size_bytes),
            'data_path' => $data_path ?: 'Not configured',
            'app_complete' => $app_usage['complete'],
            'categories' => $storage_categories,
        ],
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

function formatSize($bytes) {
    if ($bytes >= 1073741824) return round($bytes / 1073741824, 1) . ' GB';
    if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024) return round($bytes / 1024, 1) . ' KB';
    return $bytes . ' B';
}
