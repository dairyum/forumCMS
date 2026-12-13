<?php

declare(strict_types=1);

/**
 * Development utility: lists literal translation keys used in code that are
 * missing from resources/languages/{es,en}. Dynamic keys are ignored.
 */

$basePath = dirname(__DIR__);
$targets = ['app', 'resources/views', 'routes', 'database/seeders', 'plugins'];
$keys = [];

foreach ($targets as $target) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($basePath . '/' . $target, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if (!$file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }

        $contents = (string) file_get_contents($file->getPathname());

        if (preg_match_all("/__\(\s*'([^']+)'/", $contents, $matches)) {
            foreach ($matches[1] as $key) {
                $keys[$key] = true;
            }
        }

        if (preg_match_all("/trans_choice\(\s*'([^']+)'/", $contents, $matches)) {
            foreach ($matches[1] as $key) {
                $keys[$key] = true;
            }
        }
    }
}

ksort($keys);

foreach (['es', 'en'] as $locale) {
    $missing = [];

    foreach (array_keys($keys) as $key) {
        if (str_ends_with($key, '.')) {
            continue;
        }

        $parts = explode('.', $key);
        $group = count($parts) > 1 ? $parts[0] : 'messages';
        $path = $basePath . '/resources/languages/' . $locale . '/' . $group . '.php';

        if (!is_file($path)) {
            $missing[] = $key;
            continue;
        }

        $data = require $path;
        $value = $data;
        $segments = count($parts) > 1 ? array_slice($parts, 1) : [$key];
        $found = true;

        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                $found = false;
                break;
            }

            $value = $value[$segment];
        }

        if (!$found || !is_string($value)) {
            $missing[] = $key;
        }
    }

    echo strtoupper($locale) . ' MISSING (' . count($missing) . '):' . PHP_EOL;

    foreach ($missing as $key) {
        echo '  ' . $key . PHP_EOL;
    }

    echo PHP_EOL;
}
