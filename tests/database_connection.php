<?php declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';

try {
    $config = require __DIR__ . '/../config/local.php';

    $database = new Database($config);
    $pdo = $database->getConnection();

    $statement = $pdo->query('SELECT 1 AS connection_test');
    $result = $statement->fetch();

    if ((int) $result['connection_test'] !== 1) {
        throw new RuntimeException('Unexpected test result.');
    }

    echo "Database connection successful." . PHP_EOL;

    $statement = $pdo->query('SHOW TABLES');
    $tables = $statement->fetchAll(PDO::FETCH_COLUMN);

    $requiredTables = [
        'seasons',
        'clubs',
        'players',
        'users',
        'squads',
        'squad_players',
        'gameweeks',
        'fixtures',
        'player_fixture_stats',
        'player_price_history',
        'data_updates',
        'squad_imports',
        'player_gameweek_stats'
    ];

    echo PHP_EOL . "Prototype tables:" . PHP_EOL;

    foreach ($requiredTables as $table) {
        if (in_array($table, $tables, true)) {
            echo "- $table: OK" . PHP_EOL;
        } else {
            echo "- $table: MISSING" . PHP_EOL;
        }
    }

    if (array_diff($requiredTables, $tables)) {
        exit(1);
    }

    echo PHP_EOL . "Database schema verified." . PHP_EOL;

} catch (Throwable $exception) {
    echo "Database connection or test failed." . PHP_EOL;
    echo $exception->getMessage() . PHP_EOL;
    exit(1);
}
