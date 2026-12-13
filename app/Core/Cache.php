<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Cache abstraction supporting file and Redis drivers.
 */
class Cache
{
    private mixed $redis = null;

    public function __construct(private readonly Config $config)
    {
    }

    private function driver(): string
    {
        return (string) $this->config->get('cache.driver', 'file');
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if ($this->driver() === 'redis' && ($redis = $this->redisDriver()) !== null) {
            $value = $redis->get($this->prefix($key));

            return $value === false ? $default : unserialize($value);
        }

        $file = $this->filePath($key);

        if (!is_file($file)) {
            return $default;
        }

        $payload = @file_get_contents($file);

        if ($payload === false) {
            return $default;
        }

        $data = @unserialize($payload, ['allowed_classes' => false]);

        if (!is_array($data) || ($data['expires'] !== 0 && $data['expires'] < time())) {
            @unlink($file);

            return $default;
        }

        return $data['value'];
    }

    public function put(string $key, mixed $value, ?int $ttl = null): bool
    {
        $ttl ??= (int) $this->config->get('cache.ttl', 3600);

        if ($this->driver() === 'redis' && ($redis = $this->redisDriver()) !== null) {
            return $ttl > 0
                ? (bool) $redis->setex($this->prefix($key), $ttl, serialize($value))
                : (bool) $redis->set($this->prefix($key), serialize($value));
        }

        $directory = dirname($this->filePath($key));

        if (!is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }

        $payload = serialize([
            'expires' => $ttl > 0 ? time() + $ttl : 0,
            'value' => $value,
        ]);

        return file_put_contents($this->filePath($key), $payload, LOCK_EX) !== false;
    }

    public function remember(string $key, int $ttl, callable $callback): mixed
    {
        $value = $this->get($key, null);

        if ($value !== null) {
            return $value;
        }

        $value = $callback();
        $this->put($key, $value, $ttl);

        return $value;
    }

    public function forget(string $key): bool
    {
        if ($this->driver() === 'redis' && ($redis = $this->redisDriver()) !== null) {
            return (bool) $redis->del($this->prefix($key));
        }

        $file = $this->filePath($key);

        return is_file($file) ? @unlink($file) : true;
    }

    public function increment(string $key, int $ttl): int
    {
        $value = (int) $this->get($key, 0) + 1;
        $this->put($key, $value, $ttl);

        return $value;
    }

    public function flush(): void
    {
        if ($this->driver() === 'redis' && ($redis = $this->redisDriver()) !== null) {
            $keys = $redis->keys($this->prefix('*'));

            if ($keys !== []) {
                $redis->del(...$keys);
            }

            return;
        }

        $root = (string) $this->config->get('cache.path', base_path('storage/cache'));

        foreach (glob($root . '/*') ?: [] as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }

    private function filePath(string $key): string
    {
        $hash = hash('sha256', $key);
        $root = (string) $this->config->get('cache.path', base_path('storage/cache'));

        return $root . '/' . substr($hash, 0, 2) . '/' . $hash . '.cache';
    }

    private function prefix(string $key): string
    {
        return (string) $this->config->get('cache.prefix', 'nexus_') . $key;
    }

    private function redisDriver(): mixed
    {
        if ($this->redis !== null) {
            return $this->redis;
        }

        if (!class_exists(\Redis::class)) {
            return null;
        }

        try {
            $redis = new \Redis();
            $redis->connect(
                (string) $this->config->get('cache.redis.host', '127.0.0.1'),
                (int) $this->config->get('cache.redis.port', 6379),
                1.5
            );

            $password = $this->config->get('cache.redis.password');

            if ($password) {
                $redis->auth((string) $password);
            }

            $redis->select((int) $this->config->get('cache.redis.database', 0));

            return $this->redis = $redis;
        } catch (\Throwable) {
            return null;
        }
    }
}
