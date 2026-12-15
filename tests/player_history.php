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
    $repository = new PlayerRepository(createDatabaseConnection());
    $service = new PlayerService($repository);
    $result = $service->getSearch('DEMO', ['name' => 'James Wilson']);
    check($result['total'] === 1, 'Wilson exists in the demo season');
    $id = (string) $result['data'][0]['id'];
    $history = $service->getHistory('DEMO', ['id' => $id]);
    check($history !== null, 'History is returned for a valid player');
    $weeks = $history['gameweeks'];
    check(array_column($weeks, 'gameweek_number') === range(1, 15), 'All completed gameweeks in order');
    check($weeks[12]['fixture_count'] === 2 && $weeks[12]['total_points'] === 9 && $weeks[12]['minutes'] === 180, 'Double gameweek totals');
    check($weeks[13]['fixture_count'] === null && $weeks[13]['total_points'] === null && $weeks[13]['minutes'] === null && $weeks[13]['cumulative_points'] === null, 'Missing gameweek remains unknown');
    check($weeks[14]['cumulative_points'] === (int) $result['data'][0]['total_points'], 'Recorded cumulative points match demo season total');
    check(count($history['prices']) === 3 && array_column($history['prices'], 'observed_on') === ['2026-08-15', '2026-10-03', '2026-11-21'], 'Dated price observations in order');
    check($history['prices'][2]['price'] === (int) $result['data'][0]['price'], 'Latest demo observation matches current price');
    check(count($history['fixtures']) === 2 && array_map('intval', array_column($history['fixtures'], 'gameweek_number')) === [16, 17], 'Upcoming fixtures for the current club');
    foreach ($history['fixtures'] as $fixture) {
        check($fixture['opponent'] !== $result['data'][0]['club'] && in_array($fixture['venue'], ['Home', 'Away'], true), 'Opponent and venue are valid');
    }
    check($service->getHistory('NO_SUCH_SEASON', ['id' => $id]) === null, 'History respects season restrictions');
    check($service->getHistory('DEMO', ['id' => '2147483647']) === null, 'Unknown player returns no history');
    foreach (['0', 'abc', ['1']] as $invalid) {
        $rejected = false;
        try {
            $service->getHistory('DEMO', ['id' => $invalid]);
        } catch (InvalidArgumentException $exception) {
            $rejected = true;
        }
        check($rejected, 'Invalid player ID rejected');
    }
    echo "\nPlayer history checks passed.\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'Player history check failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
