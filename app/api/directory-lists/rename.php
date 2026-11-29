<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../models/BusinessDirectoryList.php';

    $input = json_decode(file_get_contents('php://input'), true);
    $id   = isset($input['id']) ? (int)$input['id'] : 0;
    $name = isset($input['name']) ? trim($input['name']) : '';

    if ($id <= 0) {
        throw new Exception("List ID is required");
    }
    if (empty($name)) {
        throw new Exception("List name is required");
    }

    $model = new BusinessDirectoryList($config);
    $model->rename($id, $name);
    $model->close();

    echo json_encode([
        'success' => true,
        'message' => 'List renamed successfully',
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
