<?php
header('Content-Type: application/json');

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../models/BusinessDirectoryList.php';

    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id <= 0) {
        throw new Exception("List ID is required");
    }

    $model = new BusinessDirectoryList($config);
    $count = $model->getCandidateCount($id);
    $model->close();

    echo json_encode([
        'success'         => true,
        'candidate_count' => $count,
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
