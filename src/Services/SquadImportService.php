<?php
declare(strict_types=1);
namespace App\Services;

use App\Adapters\SquadImportAdapter;
use App\Model\Table\SquadsTable;
use InvalidArgumentException;
use RuntimeException;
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
                throw new InvalidArgumentException('Some imported players are not in the active-season database. Update player data first.');
            }
            $ids[] = (int) $map[$externalId];
        }
        return $ids;
    }

    public function preview(string $season, int $managerId): array
    {
        $seasonId = $this->repository->findSeasonId($season);
        if ($seasonId === null) throw new InvalidArgumentException('No active-season data available.');
        try {
            $data = $this->adapter->retrieve($managerId);
        } catch (RuntimeException $exception) {
            throw new InvalidArgumentException($exception->getMessage(), 0, $exception);
        }
        $data['player_ids'] = self::mapPlayers($data['external_ids'], $this->repository->findExternalIds($seasonId));
        unset($data['external_ids']);
        return $data;
    }
}

