<?php
declare(strict_types=1);
namespace App\Services;

use App\Adapters\SquadImportAdapter;
use App\Model\Table\SquadsTable;
use InvalidArgumentException;
class SquadImportService
{
    private SquadsTable $repository;
    private SquadImportAdapter $adapter;

    public function __construct(SquadsTable $repository, SquadImportAdapter $adapter)
    {
        $this->repository = $repository;
        $this->adapter = $adapter;
    }

    public static function mapPlayers(array $externalIds, array $map): array
    {
        $ids = [];
        foreach ($externalIds as $externalId) {
            if (!isset($map[$externalId])) {
                throw new InvalidArgumentException('Some imported players are not in the player database. Update player data first.');
            }
            $ids[] = (int) $map[$externalId];
        }
        return $ids;
    }

    public function preview(int $managerId): array
    {
        $data = $this->adapter->retrieve($managerId);
        $data['player_ids'] = self::mapPlayers($data['external_ids'], $this->repository->findExternalIds());
        unset($data['external_ids']);
        return $data;
    }
}

