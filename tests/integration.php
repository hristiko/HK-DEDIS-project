<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';

// Read-only consistency checks against the unchanged DEMO dataset.
function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

try {
    $config = require __DIR__ . '/../config/app.php';
    check($config['version'] === '0.3.1', 'Unexpected application version');
    $season = 'DEMO';
    $pdo = createDatabaseConnection();
    $players = new PlayerService(new PlayerRepository($pdo));
    $squads = new SquadRepository($pdo);
    $seasonId = $squads->findSeasonId($season);
    check($seasonId !== null, 'DEMO season not found');

    $catalog = array_column($squads->findPlayers($seasonId), null, 'id');
    $options = array_column($players->getComparisonOptions($season), null, 'id');
    $dashboard = $players->getDashboard($season);
    $scatter = array_column($dashboard['price_points'], null, 'id');
    check(count($catalog) === 36 && count($options) === 36 && count($scatter) === 36,
        'Inconsistent player counts');
    check($dashboard['summary']['player_count'] === count($catalog), 'Dashboard player count differs');
    check(array_sum(array_column($dashboard['price_distribution'], 'player_count')) === count($catalog),
        'Price distribution differs from catalog');

    foreach ($catalog as $id => $entry) {
        $profile = $players->getProfile($season, ['id' => (string) $id]);
        $history = $players->getHistory($season, ['id' => (string) $id]);
        check($profile !== null && $history !== null && isset($options[$id], $scatter[$id]),
            "Player $id not present in every component");
        check($profile['price'] === (int) $entry['price'] && $profile['price'] === $scatter[$id]['price'],
            "Player $id price differs between profile, squad and dashboard");
        check($profile['position'] === $entry['position'] && $profile['position'] === $options[$id]['position'],
            "Player $id position differs");
        check($profile['club'] === $entry['club'] && $profile['club'] === $options[$id]['club'],
            "Player $id club differs");
        check((int) $profile['total_points'] === $scatter[$id]['total_points'], "Player $id points differ");
        check(count($history['gameweeks']) === $dashboard['summary']['completed_gameweeks'],
            "Player $id gameweek count differs");
        $latestPrice = end($history['prices']);
        check($latestPrice !== false && $latestPrice['price'] === $profile['price'],
            "Player $id latest demo price observation differs");
    }
    echo "OK: Profile, comparison selector, dashboard and squad catalog agree for all 36 players.\n";

    $ids = array_column($options, 'id', 'web_name');
    $pair = $players->getComparison($season, [
        'first_id' => (string) $ids['Wilson'], 'second_id' => (string) $ids['Brown']
    ]);
    check($pair !== null && count($pair) === 2, 'Comparison data missing');
    foreach ($pair as $result) {
        $id = (string) $result['player']['id'];
        $history = $players->getHistory($season, ['id' => $id]);
        foreach (['gameweek_number', 'total_points', 'minutes'] as $field) {
            check(array_column($result['gameweeks'], $field) === array_column($history['gameweeks'], $field),
                "Player $id comparison history differs from profile");
        }
        check($result['metrics'] === PlayerService::calculateMetrics($result['player'], $history['gameweeks']),
            "Player $id comparison metrics differ from profile records");
    }
    echo "OK: Comparison metrics and profile history use the same gameweeks.\n";
    echo "Version 0.3.1 integration checks passed.\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'Integration check failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
