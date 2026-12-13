<?php

declare(strict_types=1);

/**
 * Development linter: runs `php -l` on project PHP files.
 */

$basePath = dirname(__DIR__);
$directories = ['app', 'bootstrap', 'config', 'database', 'routes', 'tests', 'plugins', 'resources', 'public', 'bin', 'installer'];
$failures = 0;
$count = 0;

foreach ($directories as $directory) {
    $path = $basePath . DIRECTORY_SEPARATOR . $directory;

    if (!is_dir($path)) {
        continue;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if (!$file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }

        if (str_contains($file->getPathname(), DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR)) {
            continue;
        }

        $count++;
        exec('"' . PHP_BINARY . '" -l ' . escapeshellarg($file->getPathname()) . ' 2>&1', $output, $exitCode);

        if ($exitCode !== 0) {
            $failures++;
            fwrite(STDERR, 'FAIL: ' . $file->getPathname() . PHP_EOL . implode(PHP_EOL, $output) . PHP_EOL);
        }

        $output = [];
    }
}

echo 'PHP files checked: ' . $count . PHP_EOL;
echo 'Failures: ' . $failures . PHP_EOL;
exit($failures > 0 ? 1 : 0);
