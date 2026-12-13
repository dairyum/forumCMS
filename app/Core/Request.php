<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\HttpException;

/**
 * Immutable-ish HTTP request abstraction built from PHP superglobals.
 */
class Request
{
    /** @var array<string, mixed> */
    private array $query;
    /** @var array<string, mixed> */
    private array $body;
    /** @var array<string, string> */
    private array $headers;
    /** @var array<string, mixed> */
    private array $files;
    /** @var array<string, mixed> */
    private array $cookies;
    /** @var array<string, mixed> */
    private array $server;
    /** @var array<string, mixed> */
    private array $routeParams = [];
    /** @var array<string, mixed> */
    private array $attributes = [];

    private ?array $jsonCache = null;
    private ?object $user = null;
    private bool $userResolved = false;

    public function __construct(
        private string $method,
        private string $path,
        array $query = [],
        array $body = [],
        array $files = [],
        array $cookies = [],
        array $server = [],
        array $headers = []
    ) {
        $this->query = $query;
        $this->body = $body;
        $this->files = $files;
        $this->cookies = $cookies;
        $this->server = $server;
        $this->headers = $headers;
        $this->method = strtoupper($method);

        if ($this->method === 'POST' && isset($this->body['_method'])) {
            $spoofed = strtoupper((string) $this->body['_method']);

            if (in_array($spoofed, ['PUT', 'PATCH', 'DELETE'], true)) {
                $this->method = $spoofed;
            }
        }
    }

    public static function capture(): self
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        $basePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');

        if ($basePath !== '' && $basePath !== '/' && str_starts_with($path, $basePath)) {
            $path = substr($path, strlen($basePath));
        }

        $path = '/' . ltrim(rawurldecode($path), '/');
        $path = $path === '/' ? '/' : rtrim($path, '/');

        return new self(
            $method,
            $path === '' ? '/' : $path,
            $_GET,
            $_POST,
            $_FILES,
            $_COOKIE,
            $_SERVER,
            self::extractHeaders($_SERVER)
        );
    }

    /** @param array<string, mixed> $server @return array<string, string> */
    private static function extractHeaders(array $server): array
    {
        $headers = [];

        foreach ($server as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$name] = (string) $value;
            } elseif (in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH', 'AUTHORIZATION'], true)) {
                $name = strtolower(str_replace('_', '-', $key));
                $headers[$name] = (string) $value;
            }
        }

        if (!isset($headers['authorization']) && isset($server['REDIRECT_HTTP_AUTHORIZATION'])) {
            $headers['authorization'] = (string) $server['REDIRECT_HTTP_AUTHORIZATION'];
        }

        return $headers;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function setPath(string $path): void
    {
        $this->path = $path;
    }

    public function isMethod(string $method): bool
    {
        return $this->method === strtoupper($method);
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function isGet(): bool
    {
        return $this->method === 'GET';
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    public function query(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->query;
        }

        return $this->query[$key] ?? $default;
    }

    public function body(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $default;
    }

    public function string(string $key, string $default = ''): string
    {
        $value = $this->input($key, $default);

        return is_scalar($value) ? trim((string) $value) : $default;
    }

    public function integer(string $key, int $default = 0): int
    {
        $value = $this->input($key);

        return is_numeric($value) ? (int) $value : $default;
    }

    public function boolean(string $key, bool $default = false): bool
    {
        $value = $this->input($key);

        if ($value === null) {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? $default;
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return array_merge($this->query, $this->body);
    }

    /** @return array<string, mixed> */
    public function only(array $keys): array
    {
        $all = $this->all();
        $result = [];

        foreach ($keys as $key) {
            if (array_key_exists($key, $all)) {
                $result[$key] = $all[$key];
            }
        }

        return $result;
    }

    /** @return array<string, mixed> */
    public function except(array $keys): array
    {
        return array_diff_key($this->all(), array_flip($keys));
    }

    /** @return array<string, mixed> */
    public function file(string $key): array
    {
        return isset($this->files[$key]) && is_array($this->files[$key]) ? $this->files[$key] : [];
    }

    /** @return array<string, mixed> */
    public function files(): array
    {
        return $this->files;
    }

    public function header(string $name, ?string $default = null): ?string
    {
        return $this->headers[strtolower($name)] ?? $default;
    }

    /** @return array<string, string> */
    public function headers(): array
    {
        return $this->headers;
    }

    public function cookie(string $name, mixed $default = null): mixed
    {
        return $this->cookies[$name] ?? $default;
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function userAgent(): string
    {
        return substr((string) $this->header('user-agent', ''), 0, 500);
    }

    public function uri(): string
    {
        return (string) ($this->server['REQUEST_URI'] ?? $this->path);
    }

    public function scheme(): string
    {
        $https = ($this->server['HTTPS'] ?? '') !== '' && ($this->server['HTTPS'] ?? '') !== 'off';

        return $https || strtolower((string) $this->header('x-forwarded-proto')) === 'https' ? 'https' : 'http';
    }

    public function host(): string
    {
        $host = (string) ($this->header('host') ?? $this->server['SERVER_NAME'] ?? 'localhost');

        return preg_replace('/[^a-zA-Z0-9\.\-:\[\]]/', '', $host) ?: 'localhost';
    }

    public function isSecure(): bool
    {
        return $this->scheme() === 'https';
    }

    public function wantsJson(): bool
    {
        $accept = strtolower((string) $this->header('accept', ''));
        $requestedWith = (string) $this->header('x-requested-with', '');

        return str_contains($accept, 'application/json')
            || strtolower($requestedWith) === 'xmlhttprequest'
            || str_starts_with($this->path, '/api/');
    }

    public function json(): array
    {
        if ($this->jsonCache !== null) {
            return $this->jsonCache;
        }

        $contentType = strtolower((string) $this->header('content-type', ''));

        if (!str_contains($contentType, 'application/json')) {
            return $this->jsonCache = [];
        }

        $raw = file_get_contents('php://input') ?: '';

        if ($raw === '') {
            return $this->jsonCache = [];
        }

        try {
            $decoded = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new HttpException(400, 'Invalid JSON payload.');
        }

        return $this->jsonCache = is_array($decoded) ? $decoded : [];
    }

    public function hasHeader(string $name): bool
    {
        return isset($this->headers[strtolower($name)]);
    }

    public function bearerToken(): ?string
    {
        $header = $this->header('authorization', '');

        if ($header !== null && preg_match('/^Bearer\s+(\S+)$/i', $header, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }

    /** @param array<string, mixed> $params */
    public function setRouteParams(array $params): void
    {
        $this->routeParams = $params;
    }

    public function routeParam(string $key, mixed $default = null): mixed
    {
        return $this->routeParams[$key] ?? $default;
    }

    /** @return array<string, mixed> */
    public function routeParams(): array
    {
        return $this->routeParams;
    }

    public function setAttribute(string $key, mixed $value): void
    {
        $this->attributes[$key] = $value;
    }

    public function attribute(string $key, mixed $default = null): mixed
    {
        return $this->attributes[$key] ?? $default;
    }

    public function setUser(?object $user): void
    {
        $this->user = $user;
        $this->userResolved = true;
    }

    public function user(): ?object
    {
        return $this->user;
    }

    public function userResolved(): bool
    {
        return $this->userResolved;
    }

    public function server(string $key, mixed $default = null): mixed
    {
        return $this->server[$key] ?? $default;
    }

    public function setMethod(string $method): void
    {
        $this->method = strtoupper($method);
    }
}
