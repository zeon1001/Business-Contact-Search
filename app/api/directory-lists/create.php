<?php
header('Content-Type: application/json');

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../models/BusinessDirectoryList.php';

    $input = json_decode(file_get_contents('php://input'), true);

    $name = isset($input['name']) ? trim($input['name']) : '';
    $directoryId = isset($input['business_directory_id']) ? (int)$input['business_directory_id'] : 0;
    $mapId = isset($input['map_id']) ? (int)$input['map_id'] : 0;
    $dataSource = isset($input['data_source']) ? trim($input['data_source']) : 'Companies Office';

    if (empty($name)) {
        throw new Exception("List name is required");
    }
    if ($directoryId <= 0) {
        throw new Exception("Business directory is required");
    }
    if ($mapId <= 0) {
        throw new Exception("Map is required");
    }
    if (!in_array($dataSource, ['Companies Office', 'Google Maps'])) {
        throw new Exception("Invalid data source");
    }

    $model = new BusinessDirectoryList($config);
    $id = $model->create($name, $directoryId, $mapId, $dataSource);
    $model->close();

    echo json_encode([
        'success' => true,
        'id'      => $id,
        'message' => 'List created successfully',
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
