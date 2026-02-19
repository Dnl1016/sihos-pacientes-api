<?php
declare(strict_types=1);

// Optional helper to run SQL scripts via PDO:
// php scripts/migrate.php

use Sijos\Config\AppConfig;
use Sijos\Config\Env;
use Sijos\Infrastructure\DB\PdoFactory;

$root = dirname(__DIR__);

$composerAutoload = $root . '/vendor/autoload.php';
if (is_file($composerAutoload)) {
    require $composerAutoload;
} else {
    spl_autoload_register(function (string $class) use ($root): void {
        $prefix = 'Sijos\\';
        if (!str_starts_with($class, $prefix)) {
            return;
        }
        $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
        $path = $root . '/src/' . $relative . '.php';
        if (is_file($path)) {
            require $path;
        }
    });
}

Env::load($root . '/.env');
$config = AppConfig::fromEnv();
$pdo = PdoFactory::fromConfig($config->db);

foreach (['001_schema.sql', '002_seed.sql'] as $file) {
    $path = $root . '/scripts/' . $file;
    echo "Running $file...\n";
    $sql = file_get_contents($path);
    if ($sql === false) {
        throw new RuntimeException("Cannot read $path");
    }
    $pdo->exec($sql);
}

echo "Done.\n";

