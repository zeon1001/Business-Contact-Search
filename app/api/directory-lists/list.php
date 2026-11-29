<?php
header('Content-Type: application/json');

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../models/BusinessDirectoryList.php';

    $model = new BusinessDirectoryList($config);
    $lists = $model->listAll();
    $model->close();

    echo json_encode([
        'success' => true,
        'lists'   => $lists,
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
