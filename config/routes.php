<?php
declare(strict_types=1);

use Cake\Routing\RouteBuilder;

return function (RouteBuilder $routes): void {
    $routes->connect('/', ['controller' => 'Pages', 'action' => 'home']);
    foreach (['auth', 'players', 'player', 'comparison', 'squads', 'transfers'] as $page) {
        $routes->connect('/' . $page, ['controller' => 'Pages', 'action' => $page]);
    }
    $routes->connect('/api/auth', ['controller' => 'Users', 'action' => 'account']);
    $routes->connect('/api/players', ['controller' => 'Players', 'action' => 'index']);
    $routes->connect('/api/squads', ['controller' => 'Squads', 'action' => 'index']);
    $routes->connect('/api/transfers', ['controller' => 'Transfers', 'action' => 'index']);
    $routes->connect('/api/health', ['controller' => 'Pages', 'action' => 'health']);
};
