<?php
declare(strict_types=1);

use App\Services\PlayerService;
require_once __DIR__ . '/bootstrap.php';

// Read-only checks against the imported FPL season, not fixed demo counts.
function check(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
    echo "OK: $message\n";
}

try {
    $config = require __DIR__ . '/../config/fpl.php';
    $season = $config['live_season'];
    $pdo = createDatabaseConnection();
    $repository = table('Squads');
    $service = new PlayerService(table('Players'));
    $seasonId = $repository->findSeasonId($season);
    check($seasonId !== null, "Real season $season exists");
    $dashboard = $service->getDashboard($season);
    $summary = $dashboard['summary'];
    check(($dashboard['update']['source'] ?? null) === 'FPL' && !empty($dashboard['update']['last_success_at']), 'Successful FPL import recorded');
    check($summary['club_count'] === 20, '20 Premier League clubs');
    $count = $pdo->prepare('SELECT COUNT(*) FROM gameweeks WHERE season_id = ?');
    $count->execute([$seasonId]);
    check((int) $count->fetchColumn() === 38, '38 gameweeks');
    $count = $pdo->prepare('SELECT COUNT(*) FROM fixtures WHERE season_id = ?');
    $count->execute([$seasonId]);
    check((int) $count->fetchColumn() === 380, '380 season fixtures');
    $catalog = array_column($repository->findPlayers($seasonId), null, 'id');
    $options = array_column($service->getComparisonOptions($season), null, 'id');
    check(count($catalog) > 0 && count($catalog) === $summary['player_count'], 'Player catalog and dashboard agree');
    check(count($options) === count($catalog), 'Comparison selector includes all players');
    check(array_sum(array_column($dashboard['price_distribution'], 'player_count')) === count($catalog), 'Price bands cover the catalog');
    if ($summary['completed_gameweeks'] > 0) {
        check($summary['latest_statistics_gameweek'] !== null, 'Completed gameweeks contain recorded statistics');
    }
    foreach ($dashboard['top_players'] as $entry) {
        $id = (string) $entry['id'];
        $profile = $service->getProfile($season, ['id' => $id]);
        $history = $service->getHistory($season, ['id' => $id]);
        check($profile !== null && $history !== null && isset($catalog[$id], $options[$id]), "Player $id available in all components");
        $latest = end($history['prices']);
        check($latest !== false && $latest['price'] === $profile['price'] && $profile['price'] === (int) $catalog[$id]['price'], "Player $id price agrees");
        check(count($history['gameweeks']) === $summary['completed_gameweeks'], "Player $id gameweek history agrees");
    }
    echo 'Real-season data checks passed. Players: ' . count($catalog) . PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, 'Real-season check failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
