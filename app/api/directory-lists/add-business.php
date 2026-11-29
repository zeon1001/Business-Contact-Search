<?php
header('Content-Type: application/json');

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../models/BusinessDirectoryList.php';

    $input = json_decode(file_get_contents('php://input'), true);
    $id = isset($input['id']) ? (int)$input['id'] : 0;
    $batchSize = isset($input['batch_size']) ? (int)$input['batch_size'] : 1;

    if ($id <= 0) {
        throw new Exception("List ID is required");
    }

    $model = new BusinessDirectoryList($config);
    $result = $model->addNextBusiness($id, $batchSize);
    $model->close();

    echo json_encode(array_merge(['success' => true], $result), JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
