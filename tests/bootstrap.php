<?php
declare(strict_types=1);

use Cake\Datasource\FactoryLocator;

require dirname(__DIR__) . '/vendor/autoload.php';
$app = new App\Application(dirname(__DIR__) . '/config');
$app->bootstrap();

function table(string $name): Cake\ORM\Table
{
    return FactoryLocator::get('Table')->get($name);
}

// Separate SQL connection for fixture creation and inspection.
function createDatabaseConnection(): PDO
{
    $db = require CONFIG . 'local.php';
    $dsn = "mysql:host={$db['host']};port={$db['port']};dbname={$db['database']};charset=utf8mb4";
    return new PDO($dsn, $db['username'], $db['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
