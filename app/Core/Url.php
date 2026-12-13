<?php

declare(strict_types=1);

namespace App\Core;

class Url
{
    private string $basePath = '';

    public function __construct(
        private readonly Config $config,
        private readonly Router $router
    ) {
    }

    public function setBasePath(string $basePath): void
    {
        $this->basePath = $basePath === '/' ? '' : rtrim($basePath, '/');
    }

    public function basePath(): string
    {
        return $this->basePath;
    }

    public function to(string $path = '/', array $query = []): string
    {
        if (preg_match('#^https?://#i', $path) === 1) {
            return $path;
        }

        $path = '/' . ltrim($path, '/');
        $url = $this->basePath . $path;

        if ($url === '') {
            $url = '/';
        }

        if ($query !== []) {
            $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        }

        return $url;
    }

    public function route(string $name, array $parameters = [], bool $absolute = false): string
    {
        if ($absolute) {
            return $this->router->route($name, $parameters, true);
        }

        return $this->basePath . $this->router->route($name, $parameters, false);
    }

    public function current(): string
    {
        return (string) ($_SERVER['REQUEST_URI'] ?? '/');
    }

    public function asset(string $path): string
    {
        $path = '/' . ltrim($path, '/');
        $file = base_path('public' . $path);
        $version = is_file($file) ? '?v=' . substr((string) filemtime($file), 0, 10) : '';

        return $this->basePath . $path . $version;
    }

    public function themeAsset(string $path, ?string $theme = null): string
    {
        $theme ??= 'modern-light';

        return $this->asset('/themes/' . rawurlencode($theme) . '/' . ltrim($path, '/'));
    }

    public function media(string $path): string
    {
        return $this->basePath . '/media/' . ltrim($path, '/');
    }

    public function absolute(string $path = '/'): string
    {
        return rtrim((string) $this->config->get('app.url'), '/') . $this->to($path);
    }

    public function isCurrent(string $path): bool
    {
        $current = parse_url($this->current(), PHP_URL_PATH) ?: '/';

        return rtrim($current, '/') === rtrim($path, '/');
    }
}
