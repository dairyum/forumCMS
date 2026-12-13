<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Database-backed fixed-window rate limiter. The UPSERT keeps counters
 * atomic across concurrent requests.
 */
class RateLimiter
{
    public function __construct(private readonly Database $db)
    {
    }

    /**
     * Returns [allowed, remaining, retryAfterSeconds].
     *
     * @return array{0: bool, 1: int, 2: int}
     */
    public function attempt(string $key, int $maxAttempts, int $windowSeconds): array
    {
        $key = substr(hash('sha256', $key), 0, 64);

        $this->db->execute(
            'INSERT INTO rate_limits (rate_key, hits, reset_at, created_at)
             VALUES (?, 1, DATE_ADD(UTC_TIMESTAMP(), INTERVAL ? SECOND), UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE
                hits = IF(reset_at <= UTC_TIMESTAMP(), 1, hits + 1),
                reset_at = IF(reset_at <= UTC_TIMESTAMP(), DATE_ADD(UTC_TIMESTAMP(), INTERVAL ? SECOND), reset_at)',
            [$key, $windowSeconds, $windowSeconds]
        );

        $row = $this->db->first('SELECT hits, reset_at FROM rate_limits WHERE rate_key = ?', [$key]);

        if ($row === null) {
            return [true, $maxAttempts - 1, $windowSeconds];
        }

        $hits = (int) $row['hits'];
        $resetAt = strtotime((string) $row['reset_at'] . ' UTC') ?: time();
        $retryAfter = max(1, $resetAt - time());

        return [$hits <= $maxAttempts, max(0, $maxAttempts - $hits), $retryAfter];
    }

    public function clear(string $key): void
    {
        $this->db->execute('DELETE FROM rate_limits WHERE rate_key = ?', [substr(hash('sha256', $key), 0, 64)]);
    }

    public function purgeExpired(): int
    {
        return $this->db->execute('DELETE FROM rate_limits WHERE reset_at < UTC_TIMESTAMP()');
    }
}
