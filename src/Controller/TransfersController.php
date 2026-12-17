<?php
declare(strict_types=1);

namespace App\Controller;

use App\Services\TransferService;
use Cake\Http\Response;
use InvalidArgumentException;

class TransfersController extends AppController
{
    public function index(): Response
    {
        $this->request->allowMethod(['get']);
        try {
            $service = new TransferService($this->fetchTable('Squads'), $this->fetchTable('Players'));
            $data = $service->recommend($this->userId, $this->season,
                $this->positiveId($this->request->getQuery('squad_id')),
                $this->positiveId($this->request->getQuery('player_id')));
            return $data === null ? $this->errorJson('Squad not found.', 404)
                : $this->json(['status' => 'ok', 'data' => $data]);
        } catch (InvalidArgumentException $error) {
            return $this->errorJson($error->getMessage());
        }
    }
}
