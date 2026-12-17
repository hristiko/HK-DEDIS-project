<?php
declare(strict_types=1);
namespace App\Strategies;



class SeasonPointsStrategy implements TransferStrategy
{
    public function key(): string { return 'season_points'; }
    public function score(array $player): ?float
    {
        return $player['total_points'] === null ? null : (float) $player['total_points'];
    }
}

