<?php
declare(strict_types=1);

$root = dirname(__DIR__);
foreach (['logs', 'tmp/cache/models', 'tmp/cache/translations', 'tmp/sessions'] as $directory) {
    $path = $root . '/' . $directory;
    if (!is_dir($path) && !mkdir($path, 0700, true)) {
        throw new RuntimeException("Cannot create $path");
    }
}
$key = $root . '/config/security.key';
if (!file_exists($key)) {
    if (file_put_contents($key, bin2hex(random_bytes(32)), LOCK_EX) === false) {
        throw new RuntimeException('Cannot write the CakePHP security key.');
    }
    chmod($key, 0600);
}
if (!is_file($root . '/config/local.php')) {
    copy($root . '/config/database.example.php', $root . '/config/local.php');
    echo "Enter your MySQL credentials in config/local.php.\n";
}
