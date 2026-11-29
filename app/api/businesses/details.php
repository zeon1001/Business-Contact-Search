<?php
/** Fetch deferred Companies Office details for up to 20 displayed businesses. */
header('Content-Type: application/json');
header('Cache-Control: no-store');
try {
    $ids = array_values(array_unique(explode(',', $_GET['ids'] ?? '')));
    if (!$ids || count($ids) > 20) throw new InvalidArgumentException('Provide 1 to 20 NZBNs');
    foreach ($ids as $id) {
        if (!preg_match('/^[0-9]{1,18}$/D', $id)) throw new InvalidArgumentException('Invalid NZBN');
    }
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../models/Business.php';
    $model = new Business($config);
    try {
        $result = $model->getPaginated(1, 20, '', null, '', 'details', $ids);
    } finally {
        $model->close();
    }
    echo json_encode(['success' => true, 'businesses' => $result['businesses']], JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $e) {
    http_response_code($e instanceof InvalidArgumentException ? 400 : 500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_INVALID_UTF8_SUBSTITUTE);
}
