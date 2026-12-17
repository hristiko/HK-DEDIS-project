<?php
declare(strict_types=1);
namespace App\Strategies;



class PlayingTimeStrategy implements TransferStrategy
{
    public function key(): string { return 'playing_time'; }
    public function score(array $player): ?float
    {
        return $player['recent_total_minutes'] === null ? null : (float) $player['recent_total_minutes'];
    }
}

