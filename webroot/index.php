<?php
declare(strict_types=1);

use App\Application;
use Cake\Http\Server;

// Let the development server serve existing public assets.
if (PHP_SAPI === 'cli-server') {
    $_SERVER['PHP_SELF'] = '/index.php';
    $path = parse_url(urldecode($_SERVER['REQUEST_URI']), PHP_URL_PATH);
    if (is_string($path) && !str_contains($path, '..') && str_contains($path, '.') && is_file(__DIR__ . $path)) {
        return false;
    }
}

require dirname(__DIR__) . '/vendor/autoload.php';

$server = new Server(new Application(dirname(__DIR__) . '/config'));
$server->emit($server->run());
