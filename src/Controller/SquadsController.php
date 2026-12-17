<?php
declare(strict_types=1);

namespace App\Controller;

use App\Adapters\FplSquadAdapter;
use App\Services\SquadImportService;
use App\Services\SquadService;
use Cake\Http\Response;
use InvalidArgumentException;

class SquadsController extends AppController
{
    public function index(): Response
    {
        $this->request->allowMethod(['get', 'post']);
        $service = new SquadService($this->fetchTable('Squads'));
        try {
            if ($this->request->is('get')) {
                return $this->json(['status' => 'ok', 'season' => $this->season]
                    + $service->getEditor($this->userId, $this->season));
            }
            $data = $this->request->getData();
            return match ($data['action'] ?? '') {
                'import' => $this->preview($this->positiveId($data['manager_id'] ?? null)),
                'save' => $this->saveDraft($service, $data),
                'delete' => $service->delete($this->userId, $this->season, $data)
                    ? $this->json(['status' => 'ok', 'message' => 'Squad deleted.'])
                    : $this->errorJson('Squad not found.', 404),
                default => $this->errorJson('Invalid squad action.', 400),
            };
        } catch (InvalidArgumentException $error) {
            return $this->errorJson($error->getMessage());
        }
    }

    private function preview(int $managerId): Response
    {
        $demo = $this->season === 'DEMO';
        if (!$demo && (!$this->config['allow_live_squad_import'] || $this->season !== $this->config['live_season'])) {
            return $this->errorJson('Live squad import is disabled.', 403);
        }
        $session = $this->request->getSession();
        if (!$demo && time() - (int)$session->read('last_import_request') < 10) {
            return $this->errorJson('Please wait before requesting another import.', 429);
        }
        $session->write('last_import_request', time());
        $session->delete('import_preview');
        $importer = new SquadImportService($this->fetchTable('Squads'), new FplSquadAdapter($demo));
        $preview = $importer->preview($this->season, $managerId);
        $token = bin2hex(random_bytes(24));
        $session->write('import_preview', ['token' => $token, 'season' => $this->season,
            'user' => $this->userId, 'origin' => $preview, 'created_at' => time()]);
        return $this->json(['status' => 'ok', 'data' => $preview, 'import_token' => $token]);
    }

    private function saveDraft(SquadService $service, array $data): Response
    {
        $session = $this->request->getSession();
        $origin = null;
        if (isset($data['import_token'])) {
            $preview = $session->read('import_preview');
            if (!$preview || !is_string($data['import_token']) || $preview['season'] !== $this->season
                || $preview['user'] !== $this->userId || time() - $preview['created_at'] > 1800
                || !hash_equals($preview['token'], $data['import_token'])) {
                return $this->errorJson('Import preview expired. Import the squad again.');
            }
            $origin = $preview['origin'];
        }
        $id = $service->save($this->userId, $this->season, $data, $origin);
        if ($id === null) return $this->errorJson('Squad not found.', 404);
        if ($origin !== null) $session->delete('import_preview');
        return $this->json(['status' => 'ok', 'id' => $id, 'message' => 'Squad saved.'], isset($data['id']) ? 200 : 201);
    }
}
