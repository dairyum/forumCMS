<?php

declare(strict_types=1);

namespace App\Database\Seeders;

use PDO;
use RuntimeException;

abstract class Seeder
{
    public function __construct(protected readonly PDO $pdo)
    {
    }

    protected function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    /**
     * @param array<string, mixed> $values
     * @param array<int, string> $uniqueKeys ignored: used for ON DUPLICATE KEY
     * @param array<int, string>|null $update
     */
    protected function upsert(string $table, array $values, array $update = null): int
    {
        $this->assertIdentifier($table);
        $columns = array_keys($values);

        foreach ($columns as $column) {
            $this->assertIdentifier($column);
        }

        $placeholders = array_map(static fn (string $column): string => ':' . $column, $columns);
        $updates = $update ?? array_values(array_filter($columns, static fn (string $column): bool => !in_array($column, ['id', 'created_at'], true)));

        $updateSql = $updates === []
            ? ''
            : ' ON DUPLICATE KEY UPDATE ' . implode(', ', array_map(
                static fn (string $column): string => '`' . $column . '` = VALUES(`' . $column . '`)',
                $updates
            ));

        $sql = 'INSERT INTO `' . $table . '` (`' . implode('`, `', $columns) . '`) VALUES (' . implode(', ', $placeholders) . ')' . $updateSql;
        $statement = $this->pdo->prepare($sql);

        foreach ($values as $column => $value) {
            $statement->bindValue(':' . $column, $value);
        }

        $statement->execute();

        return (int) ($this->pdo->lastInsertId() ?: 0);
    }

    protected function id(string $table, string $column, mixed $value): ?int
    {
        $this->assertIdentifier($table);
        $this->assertIdentifier($column);
        $statement = $this->pdo->prepare('SELECT id FROM `' . $table . '` WHERE `' . $column . '` = ? LIMIT 1');
        $statement->execute([$value]);
        $id = $statement->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    protected function count(string $table, string $where = '1=1', array $bindings = []): int
    {
        $this->assertIdentifier($table);
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM `' . $table . '` WHERE ' . $where);
        $statement->execute($bindings);

        return (int) $statement->fetchColumn();
    }

    protected function assertIdentifier(string $identifier): void
    {
        if (preg_match('/^[a-zA-Z0-9_]+$/', $identifier) !== 1) {
            throw new RuntimeException('Unsafe SQL identifier in seeder: ' . $identifier);
        }
    }
}
