<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;
use RuntimeException;

/**
 * Versioned SQL migration runner. DDL statements are executed one by one;
 * each file is recorded in the `migrations` table only after all statements
 * in that file succeed.
 */
class Migrator
{
    public function __construct(
        private readonly Database $db,
        private readonly string $migrationsPath
    ) {
    }

    public function ensureMigrationsTable(): void
    {
        $this->db->pdo()->exec(
            'CREATE TABLE IF NOT EXISTS migrations (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                migration VARCHAR(255) NOT NULL,
                batch INT UNSIGNED NOT NULL DEFAULT 1,
                executed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_migrations_name (migration)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    /** @return array<int, string> */
    public function pending(): array
    {
        $this->ensureMigrationsTable();
        $executed = $this->executed();
        $files = $this->files();

        return array_values(array_filter($files, static fn (string $file): bool => !in_array($file, $executed, true)));
    }

    /** @return array<int, string> */
    public function executed(): array
    {
        $rows = $this->db->select('SELECT migration FROM migrations ORDER BY id');

        return array_map(static fn (array $row): string => (string) $row['migration'], $rows);
    }

    public function nextBatch(): int
    {
        $max = (int) $this->db->scalar('SELECT COALESCE(MAX(batch), 0) FROM migrations');

        return $max + 1;
    }

    /** @return array<int, string> */
    public function runPending(): array
    {
        $pending = $this->pending();

        if ($pending === []) {
            return [];
        }

        $batch = $this->nextBatch();
        $done = [];

        foreach ($pending as $file) {
            $this->runFile($file);
            $this->db->insert('migrations', [
                'migration' => $file,
                'batch' => $batch,
                'executed_at' => gmdate('Y-m-d H:i:s'),
            ]);
            $done[] = $file;
        }

        return $done;
    }

    public function runFile(string $file): void
    {
        $path = $this->migrationsPath . DIRECTORY_SEPARATOR . $file;

        if (!is_file($path)) {
            throw new RuntimeException('Migration not found: ' . $file);
        }

        if (!preg_match('/^[0-9]{4}_[a-zA-Z0-9_]+\.sql$/', $file)) {
            throw new RuntimeException('Invalid migration filename: ' . $file);
        }

        $sql = file_get_contents($path);

        if ($sql === false) {
            throw new RuntimeException('Unreadable migration: ' . $file);
        }

        $statements = $this->splitStatements($sql);

        foreach ($statements as $statement) {
            $trimmed = trim($statement);

            if ($trimmed === '') {
                continue;
            }

            $this->db->pdo()->exec($trimmed);
        }
    }

    /** @return array<int, string> */
    private function files(): array
    {
        if (!is_dir($this->migrationsPath)) {
            return [];
        }

        $files = glob($this->migrationsPath . DIRECTORY_SEPARATOR . '*.sql') ?: [];
        $names = array_map('basename', $files);
        sort($names, SORT_STRING);

        return $names;
    }

    /**
     * Splits a SQL script on top-level semicolons, respecting strings,
     * backticks, line comments and block comments.
     *
     * @return array<int, string>
     */
    public function splitStatements(string $sql): array
    {
        $statements = [];
        $current = '';
        $length = strlen($sql);
        $inSingle = false;
        $inDouble = false;
        $inBacktick = false;
        $inLineComment = false;
        $inBlockComment = false;

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $next = $i + 1 < $length ? $sql[$i + 1] : '';

            if ($inLineComment) {
                if ($char === "\n") {
                    $inLineComment = false;
                    $current .= $char;
                }

                continue;
            }

            if ($inBlockComment) {
                if ($char === '*' && $next === '/') {
                    $inBlockComment = false;
                    $i++;
                }

                continue;
            }

            if ($inSingle) {
                $current .= $char;

                if ($char === '\\') {
                    if ($next !== '') {
                        $current .= $next;
                        $i++;
                    }

                    continue;
                }

                if ($char === "'") {
                    if ($next === "'") {
                        $current .= $next;
                        $i++;
                    } else {
                        $inSingle = false;
                    }
                }

                continue;
            }

            if ($inDouble) {
                $current .= $char;

                if ($char === '\\') {
                    if ($next !== '') {
                        $current .= $next;
                        $i++;
                    }

                    continue;
                }

                if ($char === '"') {
                    $inDouble = false;
                }

                continue;
            }

            if ($inBacktick) {
                $current .= $char;

                if ($char === '`') {
                    $inBacktick = false;
                }

                continue;
            }

            if ($char === '-' && $next === '-' && ($i + 2 >= $length || ctype_space($sql[$i + 2]))) {
                $inLineComment = true;
                $i++;
                continue;
            }

            if ($char === '#') {
                $inLineComment = true;
                continue;
            }

            if ($char === '/' && $next === '*') {
                $inBlockComment = true;
                $i++;
                continue;
            }

            if ($char === "'") {
                $inSingle = true;
                $current .= $char;
                continue;
            }

            if ($char === '"') {
                $inDouble = true;
                $current .= $char;
                continue;
            }

            if ($char === '`') {
                $inBacktick = true;
                $current .= $char;
                continue;
            }

            if ($char === ';') {
                $statements[] = trim($current);
                $current = '';
                continue;
            }

            $current .= $char;
        }

        if (trim($current) !== '') {
            $statements[] = trim($current);
        }

        return $statements;
    }

    public function status(): array
    {
        $executed = $this->executed();
        $status = [];

        foreach ($this->files() as $file) {
            $status[] = ['migration' => $file, 'executed' => in_array($file, $executed, true)];
        }

        return $status;
    }

    public function database(): PDO
    {
        return $this->db->pdo();
    }
}
