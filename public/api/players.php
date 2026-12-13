<?php declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');

    echo json_encode([
        'status' => 'error',
        'message' => 'Method not allowed.'
    ]);

    exit;
}

try {
    require_once __DIR__ . '/../../src/bootstrap.php';

    if (!AuthSession::isAuthenticated()) {
        http_response_code(401);

        echo json_encode([
            'status' => 'error',
            'message' => 'Authentication required.'
        ]);

        exit;
    }

    $config = require __DIR__ . '/../../config/app.php';

    $pdo = createDatabaseConnection();

    $repository = new PlayerRepository($pdo);

    $service = new PlayerService($repository);

    $players = $service->getPreview(
        $config['active_season']
    );

    $response = [
        'status' => 'ok',
        'season' => $config['active_season'],
        'count' => count($players),
        'data' => $players
    ];

    echo json_encode(
        $response,
        JSON_THROW_ON_ERROR
    );

} catch (Throwable $exception) {
    http_response_code(500);

    error_log($exception->getMessage());

    echo json_encode([
        'status' => 'error',
        'message' => 'Unable to retrieve player data.'
    ]);
}
