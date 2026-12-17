<?php
declare(strict_types=1);

use App\Services\SquadService;
require_once __DIR__ . '/bootstrap.php';

function check(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
    echo "OK: $message\n";
}

function rejected(SquadService $service, int $userId, array $input): bool
{
    try {
        $service->save($userId, 'DEMO', $input);
    } catch (InvalidArgumentException $exception) {
        return true;
    }
    return false;
}

$pdo = null;
$testUsers = [];
$exitCode = 0;
try {
    $pdo = createDatabaseConnection();
    $repository = table('Squads');
    $service = new SquadService($repository);
    $seasonId = $repository->findSeasonId('DEMO');
    check($seasonId !== null, 'DEMO season exists');
    $statement = $pdo->prepare('SELECT id, fpl_id FROM players WHERE season_id = ?');
    $statement->execute([$seasonId]);
    $map = array_column($statement->fetchAll(), 'id', 'fpl_id');
    $fixtureIds = [113, 131, 111, 114, 127, 132, 105, 116, 129, 134, 106, 122, 108, 124, 130];
    $fullIds = [];
    foreach ($fixtureIds as $fplId) {
        if (!isset($map[$fplId])) throw new RuntimeException('Re-import the Stage B demo dataset first.');
        $fullIds[] = (int) $map[$fplId];
    }
    // Temporary users are removed in finally; their squads are deleted by the FK cascade.
    $statement = $pdo->prepare('INSERT INTO users (email, password_hash) VALUES (?, ?)');
    for ($i = 0; $i < 2; $i++) {
        $statement->execute(['squad-test-' . bin2hex(random_bytes(8)) . '@example.test',
            password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT)]);
        $testUsers[] = (int) $pdo->lastInsertId();
    }
    [$owner, $other] = $testUsers;
    $input = ['name' => 'Test squad', 'budget' => 1000, 'player_ids' => [$fullIds[0], $fullIds[2]]];
    $id = $service->save($owner, 'DEMO', $input);
    check($id !== null, 'Create incomplete squad');
    $squad = $service->getEditor($owner, 'DEMO')['squads'][0];
    check($squad['id'] === $id && !$squad['validation']['complete'] && $squad['validation']['errors'] === [], 'Load saved incomplete squad');
    $input = ['id' => $id, 'name' => 'Full squad', 'budget' => 1000, 'player_ids' => $fullIds];
    check($service->save($owner, 'DEMO', $input) === $id, 'Edit existing squad');
    $squad = $service->getEditor($owner, 'DEMO')['squads'][0];
    check($squad['name'] === 'Full squad' && $squad['validation']['complete'] && count($squad['player_ids']) === 15, 'Complete squad stored');
    $replacement = $fullIds;
    $replacement[0] = (int) $map[109]; // GK from club 2, which has room.
    $input['player_ids'] = $replacement;
    check($service->save($owner, 'DEMO', $input) === $id, 'Replace a selected player');
    check(in_array($replacement[0], $repository->findPlayerIds($id), true) && !in_array($fullIds[0], $repository->findPlayerIds($id), true), 'Replacement persisted');
    $input['player_ids'] = array_slice($replacement, 0, 14);
    check($service->save($owner, 'DEMO', $input) === $id && count($repository->findPlayerIds($id)) === 14, 'Remove a player and save incomplete squad');
    $before = $repository->findPlayerIds($id);
    foreach ([
        ['name' => '', 'player_ids' => []],
        ['budget' => 0, 'player_ids' => []],
        ['budget' => 1, 'player_ids' => [$fullIds[0]]],
        ['player_ids' => [$fullIds[0], $fullIds[0]]],
        ['player_ids' => [(int) $map[101], (int) $map[109], (int) $map[113]]],
        ['player_ids' => [(int) $map[101], (int) $map[102], (int) $map[106], (int) $map[108]]],
        ['player_ids' => [4294967295]],
        ['player_ids' => ['1']]
    ] as $invalid) {
        check(rejected($service, $owner, array_replace($input, $invalid)), 'Invalid request rejected: ' . json_encode($invalid));
    }
    check($repository->findPlayerIds($id) === $before, 'Rejected edits preserve saved membership');
    check($service->getEditor($other, 'DEMO')['squads'] === [], 'Other user cannot list owner squads');
    check($service->save($other, 'DEMO', $input) === null, 'Other user cannot edit owner squad');
    check(!$service->delete($other, 'DEMO', ['id' => $id]), 'Other user cannot delete owner squad');
    check($repository->findPlayerIds($id) === $before, 'Unauthorized operations preserve squad');
    // Force a foreign-key error inside the repository to check transaction rollback.
    $rolledBack = false;
    try {
        $repository->storeSquad($owner, $seasonId, $id, 'Should roll back', 1000, [4294967295]);
    } catch (\Cake\Database\Exception\QueryException $exception) {
        $rolledBack = true;
    }
    check($rolledBack && $repository->findPlayerIds($id) === $before, 'Database failure rolls back membership changes');
    check($service->getEditor($owner, 'DEMO')['squads'][0]['name'] === 'Full squad', 'Rollback preserves squad name');
    check($service->delete($owner, 'DEMO', ['id' => $id]), 'Owner can delete squad');
    check($repository->findPlayerIds($id) === [] && $service->getEditor($owner, 'DEMO')['squads'] === [], 'Squad and junction records removed');
    echo "\nSquad management tests passed.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Test failed: ' . $exception->getMessage() . PHP_EOL);
    $exitCode = 1;
} finally {
    if ($pdo !== null && $testUsers !== []) {
        try {
            $statement = $pdo->prepare('DELETE FROM users WHERE id = ?');
            foreach ($testUsers as $id) $statement->execute([$id]);
        } catch (Throwable $exception) {
            fwrite(STDERR, 'Test cleanup failed: ' . $exception->getMessage() . PHP_EOL);
            $exitCode = 1;
        }
    }
}
exit($exitCode);
