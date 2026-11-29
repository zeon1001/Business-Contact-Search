<?php
/**
 * API endpoint: GET /api/system/backup-run
 * Server-Sent Events endpoint that performs a table-by-table mysqldump
 * with real-time progress streaming.
 */

// SSE headers
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('X-Accel-Buffering: no');

// Disable all output buffering
while (ob_get_level()) ob_end_clean();
ini_set('output_buffering', 'off');
ini_set('zlib.output_compression', false);
set_time_limit(0);

function sendEvent($data) {
    echo "data: " . json_encode($data) . "\n\n";
    flush();
}

function sendError($message, $fatal = true) {
    sendEvent(['type' => 'error', 'message' => $message, 'fatal' => $fatal]);
    if ($fatal) exit();
}

function formatSizeBackup($bytes) {
    if ($bytes >= 1073741824) return round($bytes / 1073741824, 1) . ' GB';
    if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024) return round($bytes / 1024, 1) . ' KB';
    return $bytes . ' B';
}

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';

    $dbHost = $config['database']['host'];
    $dbPort = $config['database']['port'] ?? 3306;
    $dbUser = $config['database']['user'];
    $dbPass = $config['database']['pass'];
    $dbName = $config['database']['db'];

    // Verify mysqldump is available
    $mysqldumpPath = trim(shell_exec('which mysqldump 2>/dev/null') ?? '');
    if (empty($mysqldumpPath)) {
        sendError('mysqldump command not found on this server.');
    }

    // Connect to get table info
    $mysqli = new mysqli($dbHost, $dbUser, $dbPass, $dbName, $dbPort);
    if ($mysqli->connect_errno) {
        sendError('Database connection failed: ' . $mysqli->connect_error);
    }

    // Get table list with sizes from information_schema
    $tables = [];
    $totalBytes = 0;
    $dbNameEscaped = $mysqli->real_escape_string($dbName);
    $result = $mysqli->query("
        SELECT table_name, (data_length + index_length) AS size_bytes
        FROM information_schema.tables
        WHERE table_schema = '{$dbNameEscaped}'
          AND table_type = 'BASE TABLE'
        ORDER BY (data_length + index_length) ASC
    ");
    if (!$result) {
        sendError('Failed to query table information: ' . $mysqli->error);
    }
    while ($row = $result->fetch_assoc()) {
        $tables[] = [
            'name' => $row['table_name'],
            'size' => (int) $row['size_bytes'],
        ];
        $totalBytes += (int) $row['size_bytes'];
    }
    $result->free();
    $mysqli->close();

    if (empty($tables)) {
        sendError('No tables found in database.');
    }

    // Prepare backup directory and filename
    $dataDir = realpath(__DIR__ . '/../../../data');
    $backupDir = $dataDir . '/database-backups';
    if (!is_dir($backupDir)) {
        if (!mkdir($backupDir, 0755, true)) {
            sendError('Failed to create backup directory: ' . $backupDir);
        }
    }

    $timestamp = gmdate('Y-m-d\TH-i-s\Z');
    $sqlFile = $backupDir . '/backup_' . $timestamp . '.sql';
    $gzFile = $sqlFile . '.gz';

    // Build common mysqldump args
    $commonArgs = sprintf(
        '--host=%s --port=%d --user=%s --password=%s --single-transaction --routines --triggers',
        escapeshellarg($dbHost),
        (int) $dbPort,
        escapeshellarg($dbUser),
        escapeshellarg($dbPass)
    );

    // Send start event
    sendEvent([
        'type' => 'start',
        'total_tables' => count($tables),
        'total_bytes' => $totalBytes,
        'database' => $dbName,
    ]);

    $startTime = microtime(true);
    $cumulativeBytes = 0;
    $totalTables = count($tables);

    // Step 1: Dump schema (structure only, all tables)
    sendEvent([
        'type' => 'table_start',
        'table' => '(schema/structure)',
        'table_index' => 0,
        'table_size' => 0,
    ]);

    $schemaCmd = sprintf(
        '%s %s --no-data %s > %s 2>&1',
        escapeshellcmd($mysqldumpPath),
        $commonArgs,
        escapeshellarg($dbName),
        escapeshellarg($sqlFile)
    );
    $output = [];
    exec($schemaCmd, $output, $returnCode);

    if ($returnCode !== 0) {
        // Clean up partial file
        if (file_exists($sqlFile)) unlink($sqlFile);
        sendError('Schema dump failed: ' . implode("\n", $output));
    }

    sendEvent([
        'type' => 'table_done',
        'table' => '(schema/structure)',
        'table_index' => 0,
        'total_tables' => $totalTables,
        'cumulative_bytes' => 0,
        'percent' => 0.0,
        'elapsed' => round(microtime(true) - $startTime, 1),
    ]);

    // Step 2: Dump data for each table individually, appending
    foreach ($tables as $index => $table) {
        $tableNum = $index + 1;

        sendEvent([
            'type' => 'table_start',
            'table' => $table['name'],
            'table_index' => $tableNum,
            'table_size' => $table['size'],
        ]);

        $tableOutput = [];
        $tableCmd = sprintf(
            '%s %s --no-create-info %s --tables %s >> %s 2>&1',
            escapeshellcmd($mysqldumpPath),
            $commonArgs,
            escapeshellarg($dbName),
            escapeshellarg($table['name']),
            escapeshellarg($sqlFile)
        );
        exec($tableCmd, $tableOutput, $tableReturnCode);

        if ($tableReturnCode !== 0) {
            // Non-fatal: log error and continue
            sendEvent([
                'type' => 'error',
                'message' => 'mysqldump failed for table ' . $table['name'] . ': ' . implode("\n", $tableOutput),
                'fatal' => false,
            ]);
        }

        $cumulativeBytes += $table['size'];
        $percent = ($totalBytes > 0) ? round(($cumulativeBytes / $totalBytes) * 100, 1) : 100;

        sendEvent([
            'type' => 'table_done',
            'table' => $table['name'],
            'table_index' => $tableNum,
            'total_tables' => $totalTables,
            'cumulative_bytes' => $cumulativeBytes,
            'percent' => min($percent, 99.9),
            'elapsed' => round(microtime(true) - $startTime, 1),
        ]);
    }

    // Step 3: Compress with gzip
    sendEvent(['type' => 'compress_start']);

    $rawSize = filesize($sqlFile);
    $gzipCmd = sprintf('gzip -f %s 2>&1', escapeshellarg($sqlFile));
    $gzipOutput = [];
    exec($gzipCmd, $gzipOutput, $gzipReturnCode);

    if ($gzipReturnCode !== 0 || !file_exists($gzFile)) {
        if (file_exists($sqlFile)) unlink($sqlFile);
        sendError('gzip compression failed: ' . implode("\n", $gzipOutput));
    }

    $compressedSize = filesize($gzFile);
    $ratio = ($compressedSize > 0) ? round($rawSize / $compressedSize, 1) : 0;

    sendEvent([
        'type' => 'compress_done',
        'compressed_size' => $compressedSize,
        'raw_size' => $rawSize,
        'ratio' => $ratio,
    ]);

    // Step 4: Send completion
    $duration = round(microtime(true) - $startTime, 1);
    $filename = basename($gzFile);

    sendEvent([
        'type' => 'complete',
        'filename' => $filename,
        'size' => $compressedSize,
        'size_human' => formatSizeBackup($compressedSize),
        'raw_size_human' => formatSizeBackup($rawSize),
        'duration' => $duration,
    ]);

} catch (Exception $e) {
    sendError($e->getMessage());
}
