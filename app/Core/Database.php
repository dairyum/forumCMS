<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;
use Throwable;

/**
 * PDO wrapper. Every value is bound through prepared statements.
 */
class Database
{
    private ?PDO $pdo = null;

    public function __construct(private readonly Config $config)
    {
    }

    public function usePdo(PDO $pdo): void
    {
        $this->pdo = $pdo;
    }

    public function connection(): PDO
    {
        if ($this->pdo instanceof PDO) {
            return $this->pdo;
        }

        $settings = $this->config->get('database.connections.' . $this->config->get('database.default', 'mysql'));
        $dsn = sprintf(
            '%s:host=%s;port=%d;dbname=%s;charset=%s',
            $settings['driver'] ?? 'mysql',
            $settings['host'],
            $settings['port'],
            $settings['database'],
            $settings['charset'] ?? 'utf8mb4'
        );

        $this->pdo = new PDO($dsn, (string) $settings['username'], (string) $settings['password'], $settings['options'] ?? []);
        $this->pdo->exec("SET time_zone = '+00:00'");

        return $this->pdo;
    }

    public function pdo(): PDO
    {
        return $this->connection();
    }

    /** @param array<string|int, mixed> $bindings */
    public function select(string $sql, array $bindings = []): array
    {
        return $this->run($sql, $bindings)->fetchAll();
    }

    /** @param array<string|int, mixed> $bindings */
    public function first(string $sql, array $bindings = []): ?array
    {
        $row = $this->run($sql, $bindings)->fetch();

        return $row === false ? null : $row;
    }

    /** @param array<string|int, mixed> $bindings */
    public function scalar(string $sql, array $bindings = []): mixed
    {
        $value = $this->run($sql, $bindings)->fetchColumn();

        return $value === false ? null : $value;
    }

    /** @param array<string|int, mixed> $bindings */
    public function execute(string $sql, array $bindings = []): int
    {
        return $this->run($sql, $bindings)->rowCount();
    }

    /** @param array<string, mixed> $values */
    public function insert(string $table, array $values): int
    {
        $columns = array_keys($values);
        $placeholders = array_map(static fn (string $column): string => ':' . $column, $columns);

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $this->quoteIdentifier($table),
            implode(', ', array_map(fn (string $column): string => $this->quoteIdentifier($column), $columns)),
            implode(', ', $placeholders)
        );

        $this->run($sql, $values);

        return (int) $this->connection()->lastInsertId();
    }

    /** @param array<string, mixed> $values */
    public function update(string $table, array $values, string $where, array $whereBindings = []): int
    {
        $sets = [];

        foreach (array_keys($values) as $column) {
            $sets[] = $this->quoteIdentifier($column) . ' = :' . $column;
        }

        $sql = sprintf(
            'UPDATE %s SET %s WHERE %s',
            $this->quoteIdentifier($table),
            implode(', ', $sets),
            $where
        );

        return $this->run($sql, array_merge($values, $whereBindings))->rowCount();
    }

    public function delete(string $table, string $where, array $bindings = []): int
    {
        $sql = sprintf('DELETE FROM %s WHERE %s', $this->quoteIdentifier($table), $where);

        return $this->run($sql, $bindings)->rowCount();
    }

    public function beginTransaction(): void
    {
        if (!$this->connection()->inTransaction()) {
            $this->connection()->beginTransaction();
        }
    }

    public function commit(): void
    {
        if ($this->connection()->inTransaction()) {
            $this->connection()->commit();
        }
    }

    public function rollBack(): void
    {
        if ($this->connection()->inTransaction()) {
            $this->connection()->rollBack();
        }
    }

    /**
     * @template T
     * @param callable():T $callback
     * @return T
     */
    public function transaction(callable $callback): mixed
    {
        $this->beginTransaction();

        try {
            $result = $callback();
            $this->commit();

            return $result;
        } catch (Throwable $exception) {
            $this->rollBack();

            throw $exception;
        }
    }

    public function quoteIdentifier(string $identifier): string
    {
        if (preg_match('/^[a-zA-Z0-9_]+$/', $identifier) !== 1) {
            throw new PDOException('Unsafe identifier: ' . $identifier);
        }

        return '`' . $identifier . '`';
    }

    /** @param array<string|int, mixed> $bindings */
    public function run(string $sql, array $bindings = []): PDOStatement
    {
        $statement = $this->connection()->prepare($sql);

        foreach ($bindings as $key => $value) {
            $type = match (true) {
                is_int($key) => is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR,
                is_int($value) => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                $value === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };

            $parameter = is_int($key) ? $key + 1 : ':' . ltrim((string) $key, ':');
            $statement->bindValue($parameter, $value, $type);
        }

        $statement->execute();

        return $statement;
    }
}
