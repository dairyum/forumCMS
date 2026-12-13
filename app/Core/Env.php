<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Lightweight .env loader. Values never override real environment variables.
 */
final class Env
{
    /** @var array<string, string|null> */
    private static array $values = [];

    private static bool $loaded = false;

    public static function load(string $path): void
    {
        if (self::$loaded || !is_file($path)) {
            self::$loaded = true;

            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            if ($key === '') {
                continue;
            }

            if (strlen($value) >= 2) {
                $first = $value[0];
                $last = $value[strlen($value) - 1];

                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                }
            }

            $value = match ($value) {
                'null', 'NULL' => null,
                'true', 'TRUE' => 'true',
                'false', 'FALSE' => 'false',
                default => preg_replace('/\s+#.*$/', '', $value) ?? $value,
            };

            self::$values[$key] = $value;

            if (getenv($key) === false) {
                putenv($key . '=' . ($value ?? ''));
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
            }
        }

        self::$loaded = true;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, self::$values)) {
            $value = self::$values[$key];

            return $value === null || $value === '' ? $default : $value;
        }

        $value = getenv($key);

        if ($value === false) {
            $value = $_ENV[$key] ?? $_SERVER[$key] ?? null;
        }

        return $value === null || $value === '' ? $default : $value;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::get($key);

        if ($value === null) {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? $default;
    }

    /** @return array<string, string|null> */
    public static function all(): array
    {
        return self::$values;
    }

    public static function int(string $key, int $default = 0): int
    {
        $value = self::get($key);

        return $value === null || !is_numeric($value) ? $default : (int) $value;
    }

    /**
     * Writes/updates the .env file atomically. Used by the installer only.
     *
     * @param array<string, string> $values
     */
    public static function write(string $path, array $values): void
    {
        $directory = dirname($path);

        if (!is_dir($directory)) {
            throw new RuntimeException('Environment directory is missing: ' . $directory);
        }

        $lines = [];

        foreach ($values as $key => $value) {
            if (!preg_match('/^[A-Z0-9_]+$/', (string) $key)) {
                throw new RuntimeException('Invalid environment key: ' . $key);
            }

            $safe = (string) $value;
            $needsQuotes = $safe === '' || preg_match('/[\s#"\'\\\\]/', $safe) === 1;
            $lines[] = $key . '=' . ($needsQuotes ? '"' . addcslashes($safe, '"\\') . '"' : $safe);
        }

        $temporary = $path . '.tmp';
        file_put_contents($temporary, implode(PHP_EOL, $lines) . PHP_EOL, LOCK_EX);
        rename($temporary, $path);
    }
}
