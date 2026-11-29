<?php
/**
 * API endpoint: POST /api/config/test-path
 * Checks if a directory path exists, is writable, and returns file count.
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $path = $input['path'] ?? '';

    if (empty($path)) {
        echo json_encode(['success' => true, 'exists' => false, 'writable' => false, 'file_count' => 0]);
        exit();
    }

    $exists = is_dir($path);
    $writable = $exists ? is_writable($path) : false;
    $fileCount = 0;

    if ($exists) {
        $files = glob(rtrim($path, '/\\') . DIRECTORY_SEPARATOR . '*');
        if ($files !== false) {
            $fileCount = count(array_filter($files, 'is_file'));
        }
    }

    echo json_encode([
        'success'    => true,
        'exists'     => $exists,
        'writable'   => $writable,
        'file_count' => $fileCount,
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success'    => true,
        'exists'     => false,
        'writable'   => false,
        'file_count' => 0,
        'error'      => $e->getMessage(),
    ]);
}
