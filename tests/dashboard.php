<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';

function check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
    echo "OK: $message\n";
}

try {
    $service = new PlayerService(new PlayerRepository(createDatabaseConnection()));
    $data = $service->getDashboard('DEMO');
    $summary = $data['summary'];
    check($summary['player_count'] === 36 && $summary['club_count'] === 6, 'Full season player and club counts');
    check($summary['completed_gameweeks'] === 15 && $summary['latest_completed_gameweek'] === 15, 'Completed and checked gameweeks');
    check($summary['latest_statistics_gameweek'] === 15, 'Latest gameweek with recorded statistics');
    check($data['update'] !== null && $data['update']['source'] === 'DEMO' && !empty($data['update']['last_success_at']), 'Latest successful import information');
    $top = $data['top_players'];
    check(count($top) === 10 && $top[0]['web_name'] === 'Brown' && $top[0]['total_points'] === 120, 'Highest-scoring players');
    for ($i = 1; $i < count($top); $i++) {
        check($top[$i - 1]['total_points'] >= $top[$i]['total_points'], 'Descending points order');
    }
    $positions = array_column($data['positions'], null, 'position');
    check(array_keys($positions) === ['GK', 'DEF', 'MID', 'FWD'], 'Position order');
    check(array_sum(array_column($positions, 'player_count')) === 36, 'All players counted by position');
    check(array_sum(array_column($positions, 'recorded_count')) === 36, 'Known points counted by position');
    $snapshot = json_decode(file_get_contents(__DIR__ . '/../data_pipeline/sample_bootstrap.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach (['GK', 'DEF', 'MID', 'FWD'] as $index => $position) {
        $points = array_column(array_filter($snapshot['elements'], static fn($p) => $p['element_type'] === $index + 1), 'total_points');
        check(abs($positions[$position]['average_points'] - array_sum($points) / count($points)) < 0.0001, "Average points for $position");
    }
    $counts = array_fill(0, 6, 0);
    foreach ($snapshot['elements'] as $player) {
        $price = $player['now_cost'];
        $band = $price < 50 ? 0 : ($price < 60 ? 1 : ($price < 70 ? 2 : ($price < 80 ? 3 : ($price < 100 ? 4 : 5))));
        $counts[$band]++;
    }
    check(array_column($data['price_distribution'], 'player_count') === $counts, 'Non-overlapping price intervals');
    check(count($data['price_points']) === 36, 'Scatter plot records');
    foreach ($data['price_points'] as $player) {
        check(abs($player['price_millions'] - $player['price'] / 10) < 0.00001, 'Price conversion');
    }

    $empty = $service->getDashboard('NO_SUCH_SEASON');
    check($empty['summary']['player_count'] === 0 && $empty['summary']['club_count'] === 0, 'Unknown season counts');
    check($empty['summary']['latest_statistics_gameweek'] === null && $empty['summary']['latest_completed_gameweek'] === null, 'Unknown season gameweek data');
    check($empty['update'] === null && $empty['top_players'] === [] && $empty['price_points'] === [], 'Unknown season records');
    check(array_column($empty['positions'], 'average_points') === [null, null, null, null], 'Unavailable averages are not zero');
    check(array_sum(array_column($empty['price_distribution'], 'player_count')) === 0, 'Empty price intervals');
    echo "\nDashboard checks passed.\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'Dashboard check failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
