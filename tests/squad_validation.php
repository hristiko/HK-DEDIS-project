<?php
declare(strict_types=1);

use App\Services\SquadService;
require_once __DIR__ . '/bootstrap.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
    echo "OK: $message\n";
}

try {
    // Use the existing synthetic dataset, with FPL IDs standing in for internal IDs.
    $data = json_decode(file_get_contents(__DIR__ . '/../data_pipeline/sample_bootstrap.json'), true, 512, JSON_THROW_ON_ERROR);
    $positions = [1 => 'GK', 2 => 'DEF', 3 => 'MID', 4 => 'FWD'];
    $catalog = [];
    foreach ($data['elements'] as $player) {
        $catalog[] = ['id' => $player['id'], 'position' => $positions[$player['element_type']],
            'club_id' => $player['team'], 'price' => $player['now_cost']];
    }
    $ids = [113, 131, 111, 114, 127, 132, 105, 116, 129, 134, 106, 122, 108, 124, 130];
    $valid = SquadService::evaluate($ids, $catalog, 1000);
    check($valid['complete'] && $valid['errors'] === [], 'Valid 15-player squad');
    check($valid['counts'] === SquadService::POSITION_LIMITS, 'Exact position distribution');
    check($valid['cost'] === 805 && $valid['remaining'] === 195, 'Cost £80.5m and remaining £19.5m');
    check(SquadService::evaluate($ids, $catalog, 805)['complete'], 'Budget equality is allowed');
    $partial = SquadService::evaluate([113, 111], $catalog, 1000);
    check(!$partial['complete'] && $partial['errors'] === [], 'Incomplete squad is valid');
    check(SquadService::evaluate([], $catalog, 1000)['errors'] === [], 'Empty named draft is allowed');
    foreach ([
        'Duplicate player' => [113, 113],
        'Too many goalkeepers' => [101, 109, 113],
        'Too many defenders' => [102, 110, 114, 120, 126, 132],
        'Too many midfielders' => [106, 103, 116, 122, 128, 134],
        'Too many forwards' => [108, 104, 118, 124],
        'Four players from one club' => [101, 102, 106, 108],
        'Unknown player' => [999999],
        'More than 15 players' => array_merge($ids, [104])
    ] as $message => $invalid) {
        check(SquadService::evaluate($invalid, $catalog, 1000)['errors'] !== [], $message . ' rejected');
    }
    check(SquadService::evaluate($ids, $catalog, 804)['remaining'] === -1, 'Over-budget squad detected');
    // Simulate a price increase without modifying database records.
    foreach ($catalog as &$player) {
        if ($player['id'] === 113) $player['price'] += 10;
    }
    unset($player);
    $updated = SquadService::evaluate($ids, $catalog, 805);
    check($updated['cost'] === 815 && $updated['remaining'] === -10 && !$updated['complete'] && $updated['errors'] !== [],
        'Price increase flags saved squad without changing membership');
    echo "\nSquad validation tests passed.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Test failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
