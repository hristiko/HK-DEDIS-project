<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
    echo "OK: $message\n";
}

try {
    // These checks use the 36-player DEMO dataset from Stage A.
    // No records are inserted, updated or deleted by this test.
    $service = new PlayerService(new PlayerRepository(createDatabaseConnection()));
    $season = 'DEMO';
    $first = $service->getSearch($season, []);
    check($first['total'] === 36, '36 demo players available');
    check(count($first['clubs']) === 6, 'Six clubs available');
    check(count($first['data']) === 10 && $first['total_pages'] === 4, 'First page and pagination');
    $preview = $service->getPreview($season);
    check(count($preview) === 10 && $preview[0]['id'] === $first['data'][0]['id'], 'Dashboard preview remains compatible');

    $ids = [];
    $points = [];
    for ($page = 1; $page <= 4; $page++) {
        $result = $service->getSearch($season, ['page' => (string) $page]);
        foreach ($result['data'] as $player) {
            if ($player['goals'] === null) {
                throw new RuntimeException('Demo goals missing; re-import the corrected sample JSON.');
            }
            $ids[] = $player['id'];
            $points[] = (int) $player['total_points'];
        }
    }
    check(count($ids) === 36 && count(array_unique($ids)) === 36, 'Pagination has no missing or duplicate players');
    $sortedPoints = $points;
    rsort($sortedPoints);
    check($points === $sortedPoints, 'Points sorted descending across pages');

    $midfielders = $service->getSearch($season, ['position' => 'MID']);
    check($midfielders['total'] === 12, 'Midfielder filter');
    $club = $first['clubs'][0];
    $clubPlayers = $service->getSearch($season, ['club' => (string) $club['id']]);
    check($clubPlayers['total'] === 6, 'Club filter');
    foreach ($clubPlayers['data'] as $player) {
        check((int) $player['club_id'] === (int) $club['id'], 'Club ID matches selected club');
    }
    $combined = $service->getSearch($season, [
        'club' => (string) $club['id'], 'position' => 'MID',
        'min_price' => '0', 'max_price' => '100', 'sort' => 'price', 'direction' => 'asc'
    ]);
    check($combined['total'] === 2, 'Combined club, position and price filters');
    check($combined['data'][0]['price'] <= $combined['data'][1]['price'], 'Ascending price sort');

    $brown = $service->getSearch($season, ['name' => 'Thomas Brown']);
    check($brown['total'] === 1 && $brown['data'][0]['web_name'] === 'Brown', 'Full-name search');
    $player = $brown['data'][0];
    $exactPrice = number_format($player['price_millions'], 1, '.', '');
    $exact = $service->getSearch($season, [
        'name' => 'Brown', 'min_price' => $exactPrice, 'max_price' => $exactPrice
    ]);
    check($exact['total'] === 1, 'Inclusive price boundaries');
    $profile = $service->getProfile($season, ['id' => (string) $player['id']]);
    check($profile !== null && $profile['id'] === $player['id'] && $profile['price_millions'] === $player['price_millions'], 'Profile matches search record');
    check($service->getProfile('NO_SUCH_SEASON', ['id' => (string) $player['id']]) === null, 'Profile is restricted to the selected season');
    check($service->getSearch('NO_SUCH_SEASON', [])['total'] === 0, 'Search is restricted to the selected season');
    check($service->getSearch($season, ['name' => 'not-a-real-player-xyz'])['total'] === 0, 'Empty results');
    check($service->getSearch($season, ['name' => '%'])['total'] === 0, 'Literal wildcard search');
    check($service->getSearch($season, ['page' => '999'])['page'] === 4, 'Out-of-range page is clamped');

    foreach ([
        ['sort' => 'invalid'], ['direction' => 'invalid'], ['position' => 'invalid'],
        ['page' => '0'], ['club' => 'abc'], ['min_price' => '-1'],
        ['min_price' => '8.5', 'max_price' => '4.0'], ['name' => ['Brown']]
    ] as $invalid) {
        $rejected = false;
        try {
            $service->getSearch($season, $invalid);
        } catch (InvalidArgumentException $exception) {
            $rejected = true;
        }
        check($rejected, 'Invalid filter rejected: ' . json_encode($invalid));
    }
    $rejected = false;
    try {
        $service->getProfile($season, ['id' => 'abc']);
    } catch (InvalidArgumentException $exception) {
        $rejected = true;
    }
    check($rejected, 'Invalid profile ID rejected');
    echo "\nPlayer Explorer tests passed.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, "Test failed: " . $exception->getMessage() . PHP_EOL);
    exit(1);
}
