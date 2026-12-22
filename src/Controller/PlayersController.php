<?php
declare(strict_types=1);

namespace App\Controller;

use App\Services\PlayerService;
use Cake\Http\Response;
use InvalidArgumentException;

class PlayersController extends AppController
{
    public function index(): Response
    {
        $this->request->allowMethod(['get']);
        try {
            $mode = $this->request->getQuery('mode', 'preview');
            if (!in_array($mode, ['preview', 'search', 'profile', 'history', 'comparison_options', 'comparison', 'dashboard'], true)) {
                return $this->errorJson('Invalid player API mode.', 400);
            }

            $repository = $this->fetchTable('Players');
            $service = new PlayerService($repository);
            $response = ['status' => 'ok'];

            if ($mode === 'search') {
                $response = array_merge($response, $service->getSearch($this->request->getQueryParams()));
                $response['count'] = count($response['data']);
            } elseif ($mode === 'profile') {
                $player = $service->getProfile($this->request->getQueryParams());
                if ($player === null) {
                    return $this->errorJson('Player not found.', 404);
                }
                $response['data'] = $player;
            } elseif ($mode === 'history') {
                $history = $service->getHistory($this->request->getQueryParams());
                if ($history === null) {
                    return $this->errorJson('Player not found.', 404);
                }
                $response['data'] = $history;
            } elseif ($mode === 'comparison_options') {
                $response['data'] = $service->getComparisonOptions();
            } elseif ($mode === 'comparison') {
                $comparison = $service->getComparison($this->request->getQueryParams());
                if ($comparison === null) {
                    return $this->errorJson('Player not found.', 404);
                }
                $response['data'] = $comparison;
            } elseif ($mode === 'dashboard') {
                $response['data'] = $service->getDashboard();
            } else {
                // Preserve the original preview response format.
                $players = $service->getPreview();
                $response['count'] = count($players);
                $response['data'] = $players;
            }

            return $this->json($response);
        } catch (InvalidArgumentException $error) {
            return $this->errorJson($error->getMessage(), 400);
        }
    }
}
