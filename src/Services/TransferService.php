<?php
declare(strict_types=1);
namespace App\Services;

use App\Strategies\PlayingTimeStrategy;
use App\Strategies\TransferStrategy;
use App\Strategies\SeasonPointsStrategy;
use App\Strategies\RecentFormStrategy;
use App\Model\Table\PlayersTable;
use App\Model\Table\SquadsTable;
use InvalidArgumentException;
class TransferService
{
    private SquadsTable $squads;
    private PlayersTable $players;

    public function __construct(SquadsTable $squads, PlayersTable $players)
    {
        $this->squads = $squads;
        $this->players = $players;
    }

    // Validate the resulting squad, not the incoming player in isolation.
    public static function eligible(array $ids, int $outgoing, array $catalog, int $budget): array
    {
        $byId = array_column($catalog, null, 'id');
        if (!in_array($outgoing, $ids, true) || !isset($byId[$outgoing])) {
            throw new InvalidArgumentException('Choose a player in the saved squad.');
        }
        $remaining = array_values(array_filter($ids, static fn($id) => $id !== $outgoing));
        $eligible = [];
        foreach ($catalog as $player) {
            $id = (int) $player['id'];
            if (in_array($id, $ids, true) || $player['position'] !== $byId[$outgoing]['position']) continue;
            $evaluation = SquadService::evaluate([...$remaining, $id], $catalog, $budget);
            if ($evaluation['errors'] !== []) continue;
            $player['remaining_budget'] = $evaluation['remaining'];
            $eligible[] = $player;
        }
        return $eligible;
    }

    public static function best(array $candidates, TransferStrategy $strategy): ?array
    {
        $best = null;
        $bestScore = null;
        foreach ($candidates as $player) {
            $score = $strategy->score($player);
            if ($score === null) continue;
            if ($best === null || $score > $bestScore ||
                ($score === $bestScore && (int) $player['id'] < (int) $best['id'])) {
                $best = $player;
                $bestScore = $score;
            }
        }
        return $best === null ? null : array_merge($best, ['score' => $bestScore]);
    }

    public function recommend(int $userId, string $season, int $squadId, int $outgoing): ?array
    {
        $seasonId = $this->squads->findSeasonId($season);
        if ($seasonId === null) return null;
        $owned = array_column($this->squads->forOwner($userId, $seasonId), null, 'id');
        if (!isset($owned[$squadId])) return null;
        $squad = $owned[$squadId];
        $ids = $this->squads->findPlayerIds($squadId);
        $catalog = $this->squads->findPlayers($seasonId);
        $candidates = self::eligible($ids, $outgoing, $catalog, (int) $squad['budget']);
        // One bulk query for the recent history of all eligible players.
        $history = $this->players->findRecentTransferData($seasonId, array_column($candidates, 'id'), $season === 'DEMO');
        foreach ($candidates as &$player) {
            $stats = $history[(int) $player['id']] ?? ['total_points' => null, 'weeks' => []];
            $player['total_points'] = $stats['total_points'];
            $metrics = PlayerService::calculateMetrics($player, $stats['weeks']);
            $player['recent_average_points'] = $metrics['recent_average_points'];
            $player['recent_total_minutes'] = $metrics['recent_total_minutes'];
        }
        unset($player);
        $recommendations = [];
        foreach ([new SeasonPointsStrategy(), new RecentFormStrategy(), new PlayingTimeStrategy()] as $strategy) {
            $recommendations[$strategy->key()] = self::best($candidates, $strategy);
        }
        return ['eligible_count' => count($candidates), 'recommendations' => $recommendations];
    }
}

