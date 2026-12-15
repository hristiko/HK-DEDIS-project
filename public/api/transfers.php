<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function transferResponse(int $code, array $data): void
{
    http_response_code($code);
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
try {
    require_once __DIR__ . '/../../src/bootstrap.php';
    $user = AuthSession::user();
    if ($user === null) transferResponse(401, ['status' => 'error', 'message' => 'Authentication required.']);
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        header('Allow: GET');
        transferResponse(405, ['status' => 'error', 'message' => 'Method not allowed.']);
    }
    $ids = [];
    foreach (['squad_id', 'player_id'] as $key) {
        $value = $_GET[$key] ?? null;
        if (!is_string($value) || !preg_match('/^[1-9][0-9]{0,9}$/D', $value) || (int) $value > 4294967295) {
            throw new InvalidArgumentException('Select a saved squad and a player.');
        }
        $ids[] = (int) $value;
    }
    $config = require __DIR__ . '/../../config/app.php';
    $pdo = createDatabaseConnection();
    $service = new TransferService(new SquadRepository($pdo), new PlayerRepository($pdo));
    $data = $service->recommend((int) $user['id'], $config['active_season'], $ids[0], $ids[1]);
    if ($data === null) transferResponse(404, ['status' => 'error', 'message' => 'Squad not found.']);
    transferResponse(200, ['status' => 'ok', 'data' => $data]);
} catch (InvalidArgumentException $exception) {
    transferResponse(422, ['status' => 'error', 'message' => $exception->getMessage()]);
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    transferResponse(500, ['status' => 'error', 'message' => 'Unable to retrieve recommendations.']);
}
