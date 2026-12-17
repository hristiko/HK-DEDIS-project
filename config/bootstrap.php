<?php
declare(strict_types=1);

use Cake\Cache\Cache;
use Cake\Core\Configure;
use Cake\Datasource\ConnectionManager;
use Cake\Log\Log;
use Cake\Utility\Security;

require_once __DIR__ . '/paths.php';
require CORE_PATH . 'config' . DS . 'bootstrap.php';
require CAKE . 'functions.php';

date_default_timezone_set('UTC');
ini_set('display_errors', '0');
mb_internal_encoding('UTF-8');
Configure::write(require CONFIG . 'app.php');
Cache::setConfig(Configure::consume('Cache'));
Log::setConfig(Configure::consume('Log'));
ConnectionManager::setConfig(Configure::consume('Datasources'));
Security::setSalt(trim(file_get_contents(CONFIG . 'security.key')));
