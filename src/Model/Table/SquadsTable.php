<?php
declare(strict_types=1);
namespace App\Model\Table;

use Cake\ORM\Table;
class SquadsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->hasMany('SquadPlayers');
        $this->hasOne('SquadImports');
    }

    public function findSeasonId(string $season): ?int
    {
        $row = $this->getConnection()->execute('SELECT id FROM seasons WHERE name = ?', [$season])->fetch('assoc');
        return $row ? (int)$row['id'] : null;
    }

    public function findPlayers(int $seasonId): array
    {
        return $this->getConnection()->execute(
            'SELECT p.id, p.web_name, p.position, p.price, p.club_id, c.name AS club
             FROM players p JOIN clubs c ON c.id = p.club_id AND c.season_id = p.season_id
             WHERE p.season_id = ? ORDER BY p.web_name, p.id', [$seasonId]
        )->fetchAll('assoc');
    }

    public function findExternalIds(int $seasonId): array
    {
        $rows = $this->getConnection()->execute(
            'SELECT fpl_id, id FROM players WHERE season_id = ?', [$seasonId]
        )->fetchAll('assoc');
        return array_column($rows, 'id', 'fpl_id');
    }

    public function forOwner(int $userId, int $seasonId): array
    {
        return $this->find()->select([
            'id' => 'Squads.id', 'name' => 'Squads.name', 'budget' => 'Squads.budget',
            'manager_id' => 'SquadImports.manager_id', 'gameweek_number' => 'SquadImports.gameweek_number',
            'source' => 'SquadImports.source',
        ])->leftJoinWith('SquadImports')
          ->where(['Squads.user_id' => $userId, 'Squads.season_id' => $seasonId])
          ->orderByDesc('Squads.id')->disableHydration()->all()->toList();
    }

    public function findPlayerIds(int $squadId): array
    {
        $rows = $this->SquadPlayers->find()->select(['player_id'])->where(['squad_id' => $squadId])
            ->orderByAsc('player_id')->disableHydration()->all()->toList();
        return array_map('intval', array_column($rows, 'player_id'));
    }

    public function storeSquad(int $userId, int $seasonId, ?int $id, string $name, int $budget,
                               array $playerIds, ?array $origin = null): ?int
    {
        return $this->getConnection()->transactional(function () use ($userId, $seasonId, $id, $name, $budget, $playerIds, $origin) {
            if ($id === null) {
                $squad = $this->newEmptyEntity();
                $squad->user_id = $userId;
                $squad->season_id = $seasonId;
            } else {
                $squad = $this->find()->where(['id' => $id, 'user_id' => $userId, 'season_id' => $seasonId])
                    ->epilog('FOR UPDATE')->first();
                if (!$squad) return null;
                $this->SquadPlayers->deleteAll(['squad_id' => $id]);
            }
            $squad->name = $name;
            $squad->budget = $budget;
            $this->saveOrFail($squad);
            $squadId = (int)$squad->id;
            foreach ($playerIds as $playerId) {
                $this->SquadPlayers->insertQuery()->insert(['squad_id', 'player_id'])
                    ->values(['squad_id' => $squadId, 'player_id' => $playerId])->execute();
            }
            if ($origin !== null) {
                $this->SquadImports->insertQuery()->insert(['squad_id', 'manager_id', 'gameweek_number', 'source'])
                    ->values(['squad_id' => $squadId, 'manager_id' => $origin['manager_id'],
                        'gameweek_number' => $origin['gameweek_number'], 'source' => $origin['source']])->execute();
            }
            return $squadId;
        });
    }

    public function removeSquad(int $userId, int $seasonId, int $id): bool
    {
        return $this->deleteAll(['id' => $id, 'user_id' => $userId, 'season_id' => $seasonId]) === 1;
    }
}
