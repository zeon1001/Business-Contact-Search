<?php
/**
 * API endpoint: GET /api/system/backup-download?file=<filename>
 * Serves a database backup file for download.
 */

$filename = $_GET['file'] ?? '';

// Strict filename validation to prevent path traversal
if (!preg_match('/^backup_\d{4}-\d{2}-\d{2}T\d{2}-\d{2}-\d{2}Z\.sql\.gz$/', $filename)) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Invalid filename']);
    exit();
}

$backupDir = realpath(__DIR__ . '/../../../data') . '/database-backups';
$filepath = $backupDir . '/' . $filename;

if (!file_exists($filepath)) {
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Backup file not found']);
    exit();
}

header('Content-Type: application/gzip');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($filepath));
header('Cache-Control: no-cache, no-store, must-revalidate');

readfile($filepath);
