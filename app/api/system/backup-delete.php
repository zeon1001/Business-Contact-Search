<?php
/**
 * API endpoint: POST /api/system/backup-delete
 * Deletes a database backup file by filename.
 * Body: { "filename": "backup_2026-02-16T12-34-56Z.sql.gz" }
 */
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $filename = $input['filename'] ?? '';

    // Strict filename validation to prevent path traversal
    if (!preg_match('/^backup_\d{4}-\d{2}-\d{2}T\d{2}-\d{2}-\d{2}Z\.sql\.gz$/', $filename)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid filename']);
        exit();
    }

    $backupDir = realpath(__DIR__ . '/../../../data') . '/database-backups';
    $filepath = $backupDir . '/' . $filename;

    if (!file_exists($filepath)) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Backup file not found']);
        exit();
    }

    if (!unlink($filepath)) {
        throw new Exception('Failed to delete backup file');
    }

    echo json_encode(['success' => true, 'message' => 'Backup deleted successfully']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
