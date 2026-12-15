<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function playerError(int $code, string $message): void
{
    http_response_code($code);
    echo json_encode(['status' => 'error', 'message' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    playerError(405, 'Method not allowed.');
}

try {
    require_once __DIR__ . '/../../src/bootstrap.php';
    if (!AuthSession::isAuthenticated()) {
        playerError(401, 'Authentication required.');
    }

    $mode = $_GET['mode'] ?? 'preview';
    if (!in_array($mode, ['preview', 'search', 'profile', 'history', 'comparison_options', 'comparison', 'dashboard'], true)) {
        playerError(400, 'Invalid player API mode.');
    }

    $config = require __DIR__ . '/../../config/app.php';
    $season = $config['active_season'];
    $repository = new PlayerRepository(createDatabaseConnection());
    $service = new PlayerService($repository);
    $response = ['status' => 'ok', 'season' => $season];

    if ($mode === 'search') {
        $response = array_merge($response, $service->getSearch($season, $_GET));
        $response['count'] = count($response['data']);
    } elseif ($mode === 'profile') {
        $player = $service->getProfile($season, $_GET);
        if ($player === null) {
            playerError(404, 'Player not found in the active season.');
        }
        $response['data'] = $player;
    } elseif ($mode === 'history') {
        $history = $service->getHistory($season, $_GET);
        if ($history === null) {
            playerError(404, 'Player not found in the active season.');
        }
        $response['data'] = $history;
    } elseif ($mode === 'comparison_options') {
        $response['data'] = $service->getComparisonOptions($season);
    } elseif ($mode === 'comparison') {
        $comparison = $service->getComparison($season, $_GET);
        if ($comparison === null) {
            playerError(404, 'Player not found in the active season.');
        }
        $response['data'] = $comparison;
    } elseif ($mode === 'dashboard') {
        $response['data'] = $service->getDashboard($season);
    } else {
        // Preserve the original preview response format.
        $players = $service->getPreview($season);
        $response['count'] = count($players);
        $response['data'] = $players;
    }

    echo json_encode($response, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (InvalidArgumentException $exception) {
    playerError(400, $exception->getMessage());
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    playerError(500, 'Unable to retrieve player data.');
}
