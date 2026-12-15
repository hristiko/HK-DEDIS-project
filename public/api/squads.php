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
    $repository = new SquadRepository(createDatabaseConnection());
    $service = new SquadService($repository);
    if ($method === 'GET') {
        squadResponse(200, array_merge(['status' => 'ok', 'season' => $season],
            $service->getEditor($userId, $season)));
    }
    $action = $input['action'] ?? '';
    if ($action === 'import') {
        $managerId = $input['manager_id'] ?? null;
        if (!is_int($managerId) || $managerId < 1 || $managerId > 4294967295) {
            throw new InvalidArgumentException('Enter a positive numeric Manager ID.');
        }
        $demo = $season === 'DEMO';
        if (!$demo && (!$config['allow_live_squad_import'] || $season !== $config['live_season'])) {
            squadResponse(403, ['status' => 'error', 'message' => 'Live squad import is not enabled for this season.']);
        }
        if (!$demo && time() - ($_SESSION['last_import_request'] ?? 0) < 10) {
            squadResponse(429, ['status' => 'error', 'message' => 'Please wait before requesting another import.']);
        }
        $_SESSION['last_import_request'] = time();
        unset($_SESSION['import_preview']);
        $importer = new SquadImportService($repository, new FplSquadAdapter($demo));
        $preview = $importer->preview($season, $managerId);
        $token = bin2hex(random_bytes(24));
        $_SESSION['import_preview'] = ['token' => $token, 'season' => $season,
            'origin' => $preview, 'created_at' => time()];
        squadResponse(200, ['status' => 'ok', 'data' => $preview, 'import_token' => $token]);
    }
    if ($action === 'save') {
        $origin = null;
        if (isset($input['import_token'])) {
            $preview = $_SESSION['import_preview'] ?? null;
            if (!is_string($input['import_token']) || !$preview || $preview['season'] !== $season ||
                time() - $preview['created_at'] > 1800 || !hash_equals($preview['token'], $input['import_token'])) {
                throw new InvalidArgumentException('Import preview expired. Import the squad again.');
            }
            $origin = $preview['origin'];
        }
        $id = $service->save($userId, $season, $input, $origin);
        if ($origin !== null && $id !== null) unset($_SESSION['import_preview']);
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
