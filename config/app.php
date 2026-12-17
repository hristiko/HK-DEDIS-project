<?php
declare(strict_types=1);

use Cake\Cache\Engine\FileEngine;
use Cake\Database\Connection;
use Cake\Database\Driver\Mysql;
use Cake\Log\Engine\FileLog;

$db = require CONFIG . 'local.php';

return [
    'debug' => false,
    'App' => [
        'namespace' => 'App', 'encoding' => 'UTF-8', 'defaultLocale' => 'en_US',
        'base' => false, 'dir' => 'src', 'webroot' => 'webroot', 'wwwRoot' => WWW_ROOT,
        'paths' => ['templates' => [ROOT . DS . 'templates' . DS], 'plugins' => [ROOT . DS . 'plugins' . DS],
                    'locales' => [RESOURCES . 'locales' . DS]],
    ],
    'Fpl' => require CONFIG . 'fpl.php',
    'Session' => [
        'defaults' => 'cake', 'cookie' => 'FPLINSIGHT',
        'ini' => [
            'session.cookie_httponly' => true, 'session.cookie_samesite' => 'Lax',
            'session.use_strict_mode' => true, 'session.use_only_cookies' => true,
            'session.cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ],
    ],
    'Datasources' => ['default' => [
        'className' => Connection::class, 'driver' => Mysql::class,
        'host' => $db['host'], 'port' => (int)$db['port'], 'username' => $db['username'],
        'password' => $db['password'], 'database' => $db['database'],
        'encoding' => $db['charset'] ?? 'utf8mb4', 'timezone' => '+00:00',
    ]],
    'Cache' => [
        'default' => ['className' => FileEngine::class, 'path' => CACHE],
        '_cake_model_' => ['className' => FileEngine::class, 'path' => CACHE . 'models' . DS],
        '_cake_translations_' => ['className' => FileEngine::class, 'path' => CACHE . 'translations' . DS],
    ],
    'Log' => ['error' => ['className' => FileLog::class, 'path' => LOGS, 'file' => 'error',
        'levels' => ['warning', 'error', 'critical', 'alert', 'emergency']]],
    'Error' => ['log' => true, 'trace' => false],
];
