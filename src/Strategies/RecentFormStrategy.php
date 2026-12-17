<?php
declare(strict_types=1);
namespace App\Strategies;



class RecentFormStrategy implements TransferStrategy
{
    public function key(): string { return 'recent_form'; }
    public function score(array $player): ?float
    {
        return $player['recent_average_points'] === null ? null : (float) $player['recent_average_points'];
    }
}

