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
    $player = ['price' => 80, 'total_points' => 40];
    $weeks = [];
    foreach ([0, -2, 8, 10, 4, 20] as $i => $points) {
        $weeks[] = ['gameweek_number' => $i + 1, 'total_points' => $points, 'minutes' => 90];
    }
    $metrics = PlayerService::calculateMetrics($player, $weeks);
    check(abs($metrics['average_points'] - 40 / 6) < 0.00001, 'Average includes zero and negative points');
    check($metrics['recent_gameweeks'] === [2, 3, 4, 5, 6], 'Latest five completed gameweeks');
    check((float) $metrics['recent_average_points'] === 8.0, 'Recent points average');
    check($metrics['recent_total_minutes'] === 450, 'Recent minutes total');
    check((float) $metrics['points_per_million'] === 5.0, 'Points per million pounds');
    $weeks[2]['total_points'] = null;
    $metrics = PlayerService::calculateMetrics($player, $weeks);
    check($metrics['recent_average_points'] === null && $metrics['recent_points_weeks'] === 4, 'Unknown recent points remain unavailable');
    check($metrics['recent_total_minutes'] === 450, 'Minutes calculated independently');
    $weeks[2]['minutes'] = null;
    check(PlayerService::calculateMetrics($player, $weeks)['recent_total_minutes'] === null, 'Unknown recent minutes remain unavailable');
    $metrics = PlayerService::calculateMetrics(['price' => 0, 'total_points' => null], []);
    check($metrics['average_points'] === null && $metrics['points_per_million'] === null && $metrics['recent_average_points'] === null, 'Empty history and invalid denominator');
    check(PlayerService::calculateMetrics($player, array_slice($weeks, 0, 3))['recent_total_minutes'] === null, 'Fewer than five completed gameweeks');

    if (in_array('--metrics-only', $argv, true)) {
        echo "\nPerformance metric checks passed.\n";
        exit;
    }

    $service = new PlayerService(new PlayerRepository(createDatabaseConnection()));
    $options = $service->getComparisonOptions('DEMO');
    check(count($options) === 36, 'All 36 demo players selectable');
    check($service->getComparisonOptions('NO_SUCH_SEASON') === [], 'Selector respects season');
    $ids = array_column($options, 'id', 'web_name');
    $input = ['first_id' => (string) $ids['Wilson'], 'second_id' => (string) $ids['Brown']];
    $result = $service->getComparison('DEMO', $input);
    check(count($result) === 2 && $result[0]['player']['web_name'] === 'Wilson' && $result[1]['player']['web_name'] === 'Brown', 'Comparison preserves selection order');
    check(count($result[0]['gameweeks']) === 15 && count($result[1]['gameweeks']) === 15, 'Both players use the same completed gameweeks');
    $wilson = $result[0]['metrics'];
    check($wilson['recorded_points_weeks'] === 14 && abs($wilson['average_points'] - 65 / 14) < 0.00001, 'Wilson average uses recorded weeks');
    check($wilson['recent_gameweeks'] === [11, 12, 13, 14, 15], 'Recent window does not skip missing gameweeks');
    check((float) $wilson['recent_average_points'] === 5.0 && $wilson['recent_total_minutes'] === 450 && $wilson['recent_points_weeks'] === 5, 'Wilson confirmed demo blank counts as zero');
    check($result[0]['gameweeks'][12]['total_points'] === 9 && $result[0]['gameweeks'][12]['minutes'] === 180, 'Double gameweek aggregated');
    check(abs($result[1]['metrics']['points_per_million'] - 120 / 8.7) < 0.00001, 'Brown points per million');
    check($service->getComparison('NO_SUCH_SEASON', $input) === null, 'Comparison respects active season');
    check($service->getComparison('DEMO', ['first_id' => $input['first_id'], 'second_id' => '2147483647']) === null, 'Unknown player rejected');
    foreach ([$input['first_id'], '0', 'abc', ['1']] as $invalid) {
        $rejected = false;
        try {
            $service->getComparison('DEMO', ['first_id' => $input['first_id'], 'second_id' => $invalid]);
        } catch (InvalidArgumentException $exception) {
            $rejected = true;
        }
        check($rejected, 'Duplicate or invalid player ID rejected');
    }
    echo "\nPlayer comparison checks passed.\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'Player comparison check failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
