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
    $pdo = createDatabaseConnection();
    $season = $pdo->query("SELECT id FROM seasons WHERE name = 'DEMO'")->fetchColumn();
    check($season !== false, 'DEMO season exists');
    $counts = [
        'gameweeks' => ["SELECT COUNT(*) FROM gameweeks WHERE season_id = ?", 17],
        'completed gameweeks' => ["SELECT COUNT(*) FROM gameweeks WHERE season_id = ? AND finished AND data_checked", 15],
        'fixtures' => ["SELECT COUNT(*) FROM fixtures WHERE season_id = ?", 51],
        'upcoming fixtures' => ["SELECT COUNT(*) FROM fixtures WHERE season_id = ? AND NOT finished", 6],
        'player-fixture records' => ["SELECT COUNT(*) FROM player_fixture_stats h JOIN players p ON p.id = h.player_id WHERE p.season_id = ?", 540],
        'daily price observations' => ["SELECT COUNT(*) FROM player_price_history h JOIN players p ON p.id = h.player_id WHERE p.season_id = ?", 108],
        'double gameweek records' => ["SELECT COUNT(*) FROM player_gameweek_stats WHERE season_id = ? AND gameweek_number = 13 AND fixture_count = 2", 12]
    ];
    foreach ($counts as $label => [$sql, $expected]) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$season]);
        check((int) $stmt->fetchColumn() === $expected, "$label: $expected");
    }
    $stmt = $pdo->prepare('SELECT p.web_name, p.total_points, p.minutes, p.goals, p.assists, p.clean_sheets, p.bonus,
        SUM(g.total_points) AS history_points, SUM(g.minutes) AS history_minutes,
        SUM(g.goals) AS history_goals, SUM(g.assists) AS history_assists,
        SUM(g.clean_sheets) AS history_clean_sheets, SUM(g.bonus) AS history_bonus
        FROM players p JOIN player_gameweek_stats g ON g.player_id = p.id AND g.season_id = p.season_id
        WHERE p.season_id = ? GROUP BY p.id, p.web_name, p.total_points, p.minutes, p.goals, p.assists, p.clean_sheets, p.bonus');
    $stmt->execute([$season]);
    $players = $stmt->fetchAll();
    check(count($players) === 36, 'All 36 demo players have gameweek history');
    foreach ($players as $p) {
        foreach (['total_points' => 'history_points', 'minutes' => 'history_minutes', 'goals' => 'history_goals',
                  'assists' => 'history_assists', 'clean_sheets' => 'history_clean_sheets', 'bonus' => 'history_bonus'] as $a => $b) {
            if ($p[$a] === null || $p[$b] === null || (int) $p[$a] !== (int) $p[$b]) {
                throw new RuntimeException('Season totals differ for ' . $p['web_name'] . ': ' . $a);
            }
        }
    }
    check(true, 'All six season statistics agree with the historical records');
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM player_gameweek_stats a JOIN player_gameweek_stats b
        ON a.player_id = b.player_id AND a.season_id = b.season_id
        WHERE a.season_id = ? AND a.gameweek_number = 13 AND a.fixture_count = 2 AND b.gameweek_number = 14');
    $stmt->execute([$season]);
    check((int) $stmt->fetchColumn() === 0, 'Affected players have no fabricated GW14 record');
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM players p JOIN player_price_history h ON h.player_id = p.id
        WHERE p.season_id = ? AND h.observed_on = ? AND h.price = p.price');
    $stmt->execute([$season, '2026-11-21']);
    check((int) $stmt->fetchColumn() === 36, 'Latest demo price observations match player prices');
    $stmt = $pdo->prepare('SELECT last_success_at FROM data_updates WHERE season_id = ? AND source = ?');
    $stmt->execute([$season, 'DEMO']);
    check((bool) $stmt->fetchColumn(), 'Last successful import timestamp recorded');
    echo "\nHistorical data checks passed.\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'Historical data check failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
