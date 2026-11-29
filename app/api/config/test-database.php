<?php
/**
 * API endpoint: POST /api/config/test-database
 * Tests MySQL connection with provided credentials.
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $host = $input['host'] ?? 'localhost';
    $port = (int)($input['port'] ?? 3306);
    $user = $input['user'] ?? '';
    $pass = $input['pass'] ?? '';
    $db   = $input['db'] ?? '';

    // If password is masked, use existing config value
    if (is_string($pass) && preg_match('/^\*{4,}/', $pass)) {
        $config = require __DIR__ . '/../../../config/bootstrap.php';
        $pass = $config['database']['pass'];
    }

    mysqli_report(MYSQLI_REPORT_OFF);
    $mysqli = @new mysqli($host, $user, $pass, $db, $port);

    if ($mysqli->connect_errno) {
        echo json_encode([
            'success' => true,
            'connected' => false,
            'error' => $mysqli->connect_error,
        ]);
        exit();
    }

    $version = $mysqli->server_info;
    $mysqli->close();

    echo json_encode([
        'success' => true,
        'connected' => true,
        'version' => $version,
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => true,
        'connected' => false,
        'error' => $e->getMessage(),
    ]);
}
