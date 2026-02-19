<?php
declare(strict_types=1);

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

