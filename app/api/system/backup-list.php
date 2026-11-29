<?php
/**
 * API endpoint: GET /api/system/backup-list
 * Lists all database backup files in data/database-backups/
 */
header('Content-Type: application/json');

try {
    $backupDir = realpath(__DIR__ . '/../../../data') . '/database-backups';

    $backups = [];
    $totalSize = 0;

    if (is_dir($backupDir)) {
        $files = glob($backupDir . '/backup_*.sql.gz');
        foreach ($files as $file) {
            $size = filesize($file);
            $mtime = filemtime($file);
            $totalSize += $size;
            $backups[] = [
                'filename' => basename($file),
                'size' => $size,
                'size_human' => formatSizeBackup($size),
                'created' => gmdate('Y-m-d\TH:i:s\Z', $mtime),
                'created_human' => gmdate('d M Y, H:i', $mtime) . ' UTC',
            ];
        }

        // Sort newest first
        usort($backups, function ($a, $b) {
            return strcmp($b['created'], $a['created']);
        });
    }

    echo json_encode([
        'success' => true,
        'backups' => $backups,
        'total_size' => $totalSize,
        'total_size_human' => formatSizeBackup($totalSize),
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

function formatSizeBackup($bytes) {
    if ($bytes >= 1073741824) return round($bytes / 1073741824, 1) . ' GB';
    if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024) return round($bytes / 1024, 1) . ' KB';
    return $bytes . ' B';
}
