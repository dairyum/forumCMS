<?php

declare(strict_types=1);

/**
 * Autoloader bootstrap.
 *
 * Prefers Composer's optimized autoloader; falls back to a PSR-4
 * compliant autoloader so the core can boot before composer install.
 */

$basePath = dirname(__DIR__);
$composerAutoload = $basePath . '/vendor/autoload.php';

if (is_file($composerAutoload)) {
    require $composerAutoload;
}

spl_autoload_register(static function (string $class) use ($basePath): void {
    $prefix = 'App\\';
    $length = strlen($prefix);

    if (strncmp($class, $prefix, $length) !== 0) {
        return;
    }

    $relative = substr($class, $length);
    $paths = [$basePath . '/app/' . str_replace('\\', '/', $relative) . '.php'];

    if (str_starts_with($relative, 'Database\\Seeders\\')) {
        $paths[] = $basePath . '/database/seeders/' . str_replace('\\', '/', substr($relative, strlen('Database\\Seeders\\'))) . '.php';
    }

    foreach ($paths as $file) {
        if (is_file($file)) {
            require $file;

            return;
        }
    }
});

if (!function_exists('base_path')) {
    function base_path(string $path = ''): string
    {
        $base = dirname(__DIR__);

        return $path === '' ? $base : $base . DIRECTORY_SEPARATOR . ltrim($path, '/\\');
    }
}
