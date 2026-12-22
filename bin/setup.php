<?php
declare(strict_types=1);

$root = dirname(__DIR__);
foreach (['logs', 'tmp', 'tmp/cache', 'tmp/cache/models', 'tmp/cache/translations', 'tmp/sessions'] as $directory) {
    $path = $root . '/' . $directory;
    if (!is_dir($path) && !mkdir($path, 0775, true)) {
        throw new RuntimeException('Cannot create ' . $directory);
    }
}
if (!is_file($root . '/config/local.php')) {
    copy($root . '/config/database.example.php', $root . '/config/local.php');
}
$key = $root . '/config/security.key';
if (!is_file($key)) {
    file_put_contents($key, bin2hex(random_bytes(32)), LOCK_EX);
    @chmod($key, 0600);
}
echo "Application folders and local configuration prepared.\n";
