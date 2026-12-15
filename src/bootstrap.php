<?php declare(strict_types=1);

require_once __DIR__ . '/Database.php';

require_once __DIR__ . '/Repositories/PlayerRepository.php';
require_once __DIR__ . '/Repositories/UserRepository.php';

require_once __DIR__ . '/Services/PlayerService.php';
require_once __DIR__ . '/Services/AuthService.php';

require_once __DIR__ . '/Repositories/SquadRepository.php';
require_once __DIR__ . '/Services/SquadService.php';

require_once __DIR__ . '/Strategies/TransferStrategy.php';
require_once __DIR__ . '/Strategies/SeasonPointsStrategy.php';
require_once __DIR__ . '/Strategies/RecentFormStrategy.php';
require_once __DIR__ . '/Strategies/PlayingTimeStrategy.php';
require_once __DIR__ . '/Services/TransferService.php';
require_once __DIR__ . '/Adapters/SquadImportAdapter.php';
require_once __DIR__ . '/Adapters/FplSquadAdapter.php';
require_once __DIR__ . '/Services/SquadImportService.php';

require_once __DIR__ . '/AuthSession.php';

function createDatabaseConnection(): PDO
{
    $configPath = __DIR__ . '/../config/local.php';

    if (!is_file($configPath)) {
        throw new RuntimeException(
            'Database configuration file is missing.'
        );
    }

    $config = require $configPath;

    $database = new Database($config);

    return $database->getConnection();
}
