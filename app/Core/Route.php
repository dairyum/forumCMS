<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\HttpException;
use App\Exceptions\NotFoundException;

class Route
{
    /** @var array<string, string> */
    private array $wheres = [];

    public function __construct(
        private array $methods,
        private string $uri,
        private mixed $handler,
        private array $middleware = [],
        private ?string $name = null
    ) {
    }

    public function methods(): array
    {
        return $this->methods;
    }

    public function uri(): string
    {
        return $this->uri;
    }

    public function handler(): mixed
    {
        return $this->handler;
    }

    /** @return array<int, string> */
    public function middleware(): array
    {
        return $this->middleware;
    }

    public function name(?string $name = null): mixed
    {
        if ($name === null) {
            return $this->name;
        }

        $this->name = $name;

        return $this;
    }

    public function name_(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function where(string $parameter, string $pattern): self
    {
        $this->wheres[$parameter] = $pattern;

        return $this;
    }

    /** @return array<string, string>|null */
    public function matches(Request $request): ?array
    {
        if (!in_array($request->method(), $this->methods, true)) {
            return null;
        }

        $pattern = $this->compilePattern();

        if (preg_match($pattern, $request->path(), $matches) !== 1) {
            return null;
        }

        $params = [];

        foreach ($matches as $key => $value) {
            if (!is_string($key) || $value === '') {
                continue;
            }

            $params[$key] = $value;
        }

        return $params;
    }

    public function pathMatches(string $path): bool
    {
        return preg_match($this->compilePattern(), $path) === 1;
    }

    public function compilePattern(): string
    {
        $uri = '/' . trim($this->uri, '/');
        $regex = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)(\?)?\}/', function (array $matches): string {
            $name = $matches[1];
            $optional = ($matches[2] ?? '') === '?';
            $pattern = $this->wheres[$name] ?? '[^/]+';

            return '(?P<' . $name . '>' . $pattern . ')' . ($optional ? '?' : '');
        }, $uri);

        $regex = str_replace('//', '/', (string) $regex);

        return '#^' . $regex . '$#u';
    }

    /** @param array<string, mixed> $parameters */
    public function buildPath(array $parameters): string
    {
        $used = [];
        $uri = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)(\?)?\}/', function (array $matches) use ($parameters, &$used): string {
            $name = $matches[1];
            $optional = ($matches[2] ?? '') === '?';

            if (array_key_exists($name, $parameters)) {
                $used[$name] = true;
                $value = (string) $parameters[$name];
                $value = rawurlencode($value);

                return $value;
            }

            return $optional ? '' : '{' . $name . '}';
        }, '/' . trim($this->uri, '/'));

        $uri = preg_replace('#/+#', '/', (string) $uri) ?: '/';

        $query = array_diff_key($parameters, $used);

        if ($query !== []) {
            $uri .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        }

        return $uri;
    }
}
