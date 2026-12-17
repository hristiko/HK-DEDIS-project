<?php
declare(strict_types=1);
namespace App\Services;

use App\Model\Table\SquadsTable;
use InvalidArgumentException;
class SquadService
{
    public const POSITION_LIMITS = ['GK' => 2, 'DEF' => 5, 'MID' => 5, 'FWD' => 3];
    public const CLUB_LIMIT = 3;
    public const DEFAULT_BUDGET = 1000;

    private SquadsTable $repository;

    public function __construct(SquadsTable $repository)
    {
        $this->repository = $repository;
    }

    // Prices and budgets are integers in tenths of a million pounds.
    // The catalog comes from the database, never from the browser.
    public static function evaluate(array $ids, array $catalog, int $budget): array
    {
        $counts = array_fill_keys(array_keys(self::POSITION_LIMITS), 0);
        $clubs = [];
        $cost = 0;
        $errors = [];
        $players = array_column($catalog, null, 'id');
        if (count($ids) > 15) {
            $errors[] = 'A squad can contain at most 15 players.';
        }
        if (count(array_unique($ids)) !== count($ids)) {
            $errors[] = 'A player cannot appear twice in a squad.';
        }
        foreach (array_unique($ids) as $id) {
            if (!isset($players[$id])) {
                $errors[] = 'A selected player does not belong to the active season.';
                continue;
            }
            $player = $players[$id];
            $counts[$player['position']]++;
            $club = $player['club_id'];
            $clubs[$club] = ($clubs[$club] ?? 0) + 1;
            $cost += (int) $player['price'];
        }
        foreach (self::POSITION_LIMITS as $position => $limit) {
            if ($counts[$position] > $limit) {
                $errors[] = "At most $limit $position players are allowed.";
            }
        }
        foreach ($clubs as $count) {
            if ($count > self::CLUB_LIMIT) {
                $errors[] = 'At most three players from one club are allowed.';
                break;
            }
        }
        if ($cost > $budget) {
            $errors[] = 'The squad exceeds its budget.';
        }
        return [
            'cost' => $cost,
            'remaining' => $budget - $cost,
            'counts' => $counts,
            'complete' => count($ids) === 15 && $errors === [],
            'errors' => $errors
        ];
    }

    private function seasonId(string $season): int
    {
        $id = $this->repository->findSeasonId($season);
        if ($id === null) {
            throw new InvalidArgumentException('No data available for the active season.');
        }
        return $id;
    }

    public function getEditor(int $userId, string $season): array
    {
        $seasonId = $this->seasonId($season);
        $players = $this->repository->findPlayers($seasonId);
        $squads = $this->repository->forOwner($userId, $seasonId);
        foreach ($squads as &$squad) {
            $squad['id'] = (int) $squad['id'];
            $squad['budget'] = (int) $squad['budget'];
            $squad['player_ids'] = $this->repository->findPlayerIds($squad['id']);
            $squad['validation'] = self::evaluate($squad['player_ids'], $players, $squad['budget']);
        }
        unset($squad);
        return ['players' => $players, 'squads' => $squads,
                'default_budget' => self::DEFAULT_BUDGET,
                'position_limits' => self::POSITION_LIMITS, 'club_limit' => self::CLUB_LIMIT];
    }

    private function positiveId($value): int
    {
        if (!is_int($value) || $value < 1 || $value > 4294967295) {
            throw new InvalidArgumentException('Invalid identifier.');
        }
        return $value;
    }

    public function save(int $userId, string $season, array $input, ?array $origin = null): ?int
    {
        $id = isset($input['id']) ? $this->positiveId($input['id']) : null;
        if ($origin !== null && $id !== null) {
            throw new InvalidArgumentException('Save the imported squad as a new squad.');
        }
        $name = $input['name'] ?? '';
        $budget = $input['budget'] ?? self::DEFAULT_BUDGET;
        $ids = $input['player_ids'] ?? null;
        if (!is_string($name) || !preg_match('/^.{1,100}$/usD', trim($name)) ||
            preg_match('/[\x00-\x1F\x7F]/', $name)) {
            throw new InvalidArgumentException('Enter a squad name of 1 to 100 characters.');
        }
        if (!is_int($budget) || $budget < 1 || $budget > 9999) {
            throw new InvalidArgumentException('Budget must be between £0.1m and £999.9m.');
        }
        if (!is_array($ids) || array_values($ids) !== $ids || count($ids) > 15) {
            throw new InvalidArgumentException('Select up to 15 players.');
        }
        foreach ($ids as $playerId) {
            $this->positiveId($playerId);
        }
        $seasonId = $this->seasonId($season);
        $players = $this->repository->findPlayers($seasonId);
        $result = self::evaluate($ids, $players, $budget);
        if ($result['errors'] !== []) {
            throw new InvalidArgumentException(implode(' ', $result['errors']));
        }
        return $this->repository->storeSquad($userId, $seasonId, $id, trim($name), $budget, $ids, $origin);
    }

    public function delete(int $userId, string $season, array $input): bool
    {
        return $this->repository->removeSquad($userId, $this->seasonId($season),
            $this->positiveId($input['id'] ?? null));
    }
}

