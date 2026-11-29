<?php
/** Read-only schema introspection; exports definitions without table rows. */
class SchemaExport {
    private static function permissionError($path) {
        $user = 'the PHP/web-server user';
        if (function_exists('posix_geteuid') && function_exists('posix_getpwuid')) {
            $account = posix_getpwuid(posix_geteuid());
            if ($account && !empty($account['name'])) $user = $account['name'];
        }
        return new RuntimeException(
            'Schema export needs filesystem write access. PHP runs as ' . $user .
            '. Grant that user write and directory traversal permission on ' . $path .
            '. If .export.lock already exists, it must also be writable by that user. ' .
            'The folder may have been created by the deployment/SFTP user.'
        );
    }

    public static function dump($config, $directory) {
        // Check storage before spending time introspecting the database.
        if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw self::permissionError($directory);
        }
        $directory = realpath($directory);
        clearstatcache(true, $directory);
        if (!is_writable($directory)) throw self::permissionError($directory);
        $lockPath = $directory . '/.export.lock';
        if (file_exists($lockPath) && !is_writable($lockPath)) {
            throw self::permissionError($directory);
        }
        $db = $config['database'];
        $connection = new mysqli($db['host'], $db['user'], $db['pass'], $db['db'], $db['port']);
        if ($connection->connect_errno) throw new RuntimeException('Database connection failed');
        $connection->set_charset('utf8mb4');
        $temporary = null;
        try {
            $query = function($sql) use ($connection) {
                $result = $connection->query($sql);
                if (!$result) throw new RuntimeException('Schema query failed: ' . $connection->error);
                return $result;
            };
            $quote = function($name) { return '`' . str_replace('`', '``', $name) . '`'; };
            $started = new DateTimeImmutable('now', new DateTimeZone('UTC'));
            $stamp = $started->format('Y-m-d\TH-i-s-u\Z');
            $schema = $connection->real_escape_string($db['db']);
            $sql = '-- Live database DDL: ' . str_replace(["\r", "\n"], '', $db['db']) . "\n";
            $sql .= '-- Export started: ' . $started->format('Y-m-d\TH:i:s.u\Z') . "\n";
            $sql .= "-- Objects visible to the configured database account. No table rows exported.\n";
            $sql .= '-- Server: ' . $connection->server_info . "\n\n";
            $counts = [];
            // Tables include columns, indexes, foreign keys, engine and table options.
            $objects = $query("SELECT TABLE_NAME AS name, TABLE_TYPE AS kind FROM information_schema.TABLES WHERE TABLE_SCHEMA = '$schema' ORDER BY TABLE_TYPE, TABLE_NAME");
            while ($object = $objects->fetch_assoc()) {
                $kind = $object['kind'] === 'VIEW' ? 'VIEW' : 'TABLE';
                $row = $query('SHOW CREATE ' . $kind . ' ' . $quote($object['name']))->fetch_assoc();
                $definition = $row[$kind === 'VIEW' ? 'Create View' : 'Create Table'] ?? null;
                if (!$definition) throw new RuntimeException('Definition unavailable: ' . $object['name']);
                $sql .= '-- ' . $kind . ': ' . str_replace(["\r", "\n"], '', $object['name']) . "\n" . $definition . ";\n\n";
                $counts[$kind] = ($counts[$kind] ?? 0) + 1;
            }
            // SHOW CREATE preserves multi-statement bodies and object options.
            $groups = [
                ['TRIGGERS', 'TRIGGER_SCHEMA', 'TRIGGER_NAME', 'TRIGGER', 'SQL Original Statement'],
                ['ROUTINES', 'ROUTINE_SCHEMA', 'ROUTINE_NAME', null, null],
                ['EVENTS', 'EVENT_SCHEMA', 'EVENT_NAME', 'EVENT', 'Create Event'],
            ];
            foreach ($groups as $group) {
                [$table, $schemaColumn, $nameColumn, $kind, $createColumn] = $group;
                $typeColumn = $table === 'ROUTINES' ? ', ROUTINE_TYPE AS kind' : '';
                $objects = $query("SELECT $nameColumn AS name$typeColumn FROM information_schema.$table WHERE $schemaColumn = '$schema' ORDER BY $nameColumn");
                while ($object = $objects->fetch_assoc()) {
                    $objectKind = $kind ?? $object['kind'];
                    if (!in_array($objectKind, ['TRIGGER', 'PROCEDURE', 'FUNCTION', 'EVENT'], true)) throw new RuntimeException('Unknown schema object type');
                    $row = $query('SHOW CREATE ' . $objectKind . ' ' . $quote($object['name']))->fetch_assoc();
                    $definition = $row[$createColumn ?? ('Create ' . ucfirst(strtolower($objectKind)))] ?? null;
                    if (!$definition) throw new RuntimeException('Definition unavailable: ' . $object['name']);
                    $sql .= "DELIMITER ;;\n" . $definition . ";;\nDELIMITER ;\n\n";
                    $counts[$objectKind] = ($counts[$objectKind] ?? 0) + 1;
                }
            }
            $sql .= '-- Export completed: ' . gmdate('Y-m-d\TH:i:s\Z') . "\n";
            // Serialize publication so latest.json always describes the last completed export.
            $lock = @fopen($lockPath, 'c');
            if (!$lock) throw self::permissionError($directory);
            try {
                if (!flock($lock, LOCK_EX)) throw new RuntimeException('Cannot lock schema export directory');
                $filename = 'schema_' . $stamp . '_' . bin2hex(random_bytes(4)) . '.sql';
                $temporary = tempnam($directory, '.schema-');
                if (!$temporary || file_put_contents($temporary, $sql) !== strlen($sql)) throw new RuntimeException('Cannot write schema export');
                if (!rename($temporary, $directory . '/' . $filename)) throw new RuntimeException('Cannot publish schema export');
                $temporary = null;
                $metadata = [
                    'file' => $filename,
                    'path' => 'database/schema-exports/' . $filename,
                    'database' => $db['db'],
                    'started_at' => $started->format('Y-m-d\TH:i:s.u\Z'),
                    'completed_at' => gmdate('Y-m-d\TH:i:s\Z'),
                    'bytes' => strlen($sql),
                    'objects' => $counts,
                ];
                $temporary = tempnam($directory, '.latest-');
                $json = json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
                if (!$temporary || file_put_contents($temporary, $json) !== strlen($json)) throw new RuntimeException('Cannot write latest export manifest');
                if (!rename($temporary, $directory . '/latest.json')) throw new RuntimeException('Cannot publish latest export manifest');
                $temporary = null;
                return $metadata;
            } finally {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        } finally {
            if ($temporary && is_file($temporary)) unlink($temporary);
            $connection->close();
        }
    }
}
