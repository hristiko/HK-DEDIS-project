<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function squadResponse(int $code, array $data): void
{
    http_response_code($code);
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

try {
    require_once __DIR__ . '/../../src/bootstrap.php';
    $user = AuthSession::user();
    if ($user === null) {
        squadResponse(401, ['status' => 'error', 'message' => 'Authentication required.']);
    }
    $method = $_SERVER['REQUEST_METHOD'];
    if (!in_array($method, ['GET', 'POST'], true)) {
        header('Allow: GET, POST');
        squadResponse(405, ['status' => 'error', 'message' => 'Method not allowed.']);
    }
    $config = require __DIR__ . '/../../config/app.php';
    $season = $config['active_season'];
    $userId = (int) $user['id'];
    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($input)) {
            throw new InvalidArgumentException('Invalid request.');
        }
        $token = $input['csrf_token'] ?? '';
        if (!is_string($token) || !AuthSession::verifyCsrfToken($token)) {
            squadResponse(403, ['status' => 'error', 'message' => 'Invalid request token. Reload the page.']);
        }
    }
    $service = new SquadService(new SquadRepository(createDatabaseConnection()));
    if ($method === 'GET') {
        squadResponse(200, array_merge(['status' => 'ok', 'season' => $season],
            $service->getEditor($userId, $season)));
    }
    $action = $input['action'] ?? '';
    if ($action === 'save') {
        $id = $service->save($userId, $season, $input);
        if ($id === null) {
            squadResponse(404, ['status' => 'error', 'message' => 'Squad not found.']);
        }
        squadResponse(isset($input['id']) ? 200 : 201,
            ['status' => 'ok', 'id' => $id, 'message' => 'Squad saved.']);
    }
    if ($action === 'delete') {
        if (!$service->delete($userId, $season, $input)) {
            squadResponse(404, ['status' => 'error', 'message' => 'Squad not found.']);
        }
        squadResponse(200, ['status' => 'ok', 'message' => 'Squad deleted.']);
    }
    throw new InvalidArgumentException('Invalid squad action.');
} catch (JsonException $exception) {
    squadResponse(400, ['status' => 'error', 'message' => 'Invalid JSON request.']);
} catch (InvalidArgumentException $exception) {
    squadResponse(422, ['status' => 'error', 'message' => $exception->getMessage()]);
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    squadResponse(500, ['status' => 'error', 'message' => 'Unable to process squad request.']);
}
