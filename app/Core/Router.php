<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\HttpException;
use App\Exceptions\NotFoundException;
use Closure;

class Router
{
    /** @var array<int, Route> */
    private array $routes = [];

    /** @var array<string, Route> */
    private array $named = [];

    /** @var array<string, mixed> */
    private array $groupStack = [];

    private string $basePath = '';

    public function __construct(private readonly Container $container)
    {
    }

    public function setBasePath(string $basePath): void
    {
        $this->basePath = rtrim($basePath, '/');
    }

    public function basePath(): string
    {
        return $this->basePath;
    }

    public function get(string $uri, mixed $handler, array $middleware = []): Route
    {
        return $this->add(['GET', 'HEAD'], $uri, $handler, $middleware);
    }

    public function post(string $uri, mixed $handler, array $middleware = []): Route
    {
        return $this->add(['POST'], $uri, $handler, $middleware);
    }

    public function put(string $uri, mixed $handler, array $middleware = []): Route
    {
        return $this->add(['PUT'], $uri, $handler, $middleware);
    }

    public function patch(string $uri, mixed $handler, array $middleware = []): Route
    {
        return $this->add(['PATCH'], $uri, $handler, $middleware);
    }

    public function delete(string $uri, mixed $handler, array $middleware = []): Route
    {
        return $this->add(['DELETE'], $uri, $handler, $middleware);
    }

    public function options(string $uri, mixed $handler, array $middleware = []): Route
    {
        return $this->add(['OPTIONS'], $uri, $handler, $middleware);
    }

    public function any(string $uri, mixed $handler, array $middleware = []): Route
    {
        return $this->add(['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'], $uri, $handler, $middleware);
    }

    /**
     * @param array<string, mixed> $attributes prefix, middleware, name
     */
    public function group(array $attributes, callable $routes): void
    {
        $this->groupStack[] = $attributes;
        $routes($this);
        array_pop($this->groupStack);
    }

    public function add(array $methods, string $uri, mixed $handler, array $middleware = []): Route
    {
        $prefix = '';
        $groupMiddleware = [];
        $namePrefix = '';

        foreach ($this->groupStack as $group) {
            $prefix .= '/' . trim((string) ($group['prefix'] ?? ''), '/');
            $groupMiddleware = array_merge($groupMiddleware, $group['middleware'] ?? []);
            $namePrefix .= (string) ($group['name'] ?? '');
        }

        $uri = '/' . trim($prefix . '/' . trim($uri, '/'), '/');
        $uri = $uri === '//' ? '/' : $uri;

        $route = new Route(
            $methods,
            $uri,
            $handler,
            array_values(array_unique(array_merge($groupMiddleware, $middleware))),
            $namePrefix !== '' ? $namePrefix . trim($uri === '/' ? 'home' : str_replace('/', '.', trim($uri, '/')), '.') : null
        );

        $this->routes[] = $route;

        return $route;
    }

    public function name(string $name): Route
    {
        $route = end($this->routes);

        if (!$route instanceof Route) {
            throw new \RuntimeException('Cannot name route: no routes registered.');
        }

        $route->name_($name);
        $this->named[$name] = $route;

        return $route;
    }

    public function dispatch(Request $request): Response
    {
        $pathMatched = false;

        foreach ($this->routes as $route) {
            if (!$route->pathMatches($request->path())) {
                continue;
            }

            $pathMatched = true;
            $params = $route->matches($request);

            if ($params === null) {
                continue;
            }

            $request->setRouteParams($params);
            $request->setAttribute('route', $route);

            $pipeline = new Pipeline($this->container);
            $middleware = $route->middleware();

            return $pipeline->send($request)->through($middleware)->then(
                fn (Request $request): Response => $this->runHandler($route, $request)
            );
        }

        if ($pathMatched) {
            throw new HttpException(405, 'Method Not Allowed', ['Allow' => $this->allowedMethodsFor($request->path())]);
        }

        throw new NotFoundException();
    }

    private function allowedMethodsFor(string $path): string
    {
        $methods = [];

        foreach ($this->routes as $route) {
            if ($route->pathMatches($path)) {
                $methods = array_merge($methods, $route->methods());
            }
        }

        return implode(', ', array_unique($methods));
    }

    private function runHandler(Route $route, Request $request): Response
    {
        $handler = $route->handler();

        if ($handler instanceof Closure) {
            $result = $handler($request);
        } elseif (is_array($handler) && count($handler) === 2 && is_string($handler[0])) {
            $controller = $this->container->make($handler[0]);
            $method = $handler[1];

            if (!method_exists($controller, $method)) {
                throw new \RuntimeException(sprintf('Handler [%s@%s] does not exist.', $handler[0], $method));
            }

            $result = $controller->{$method}($request);
        } elseif (is_string($handler) && str_contains($handler, '@')) {
            [$class, $method] = explode('@', $handler, 2);
            $controller = $this->container->make($class);
            $result = $controller->{$method}($request);
        } elseif (is_callable($handler)) {
            $result = $handler($request);
        } else {
            throw new \RuntimeException('Invalid route handler.');
        }

        return $this->normalize($result, $request);
    }

    private function normalize(mixed $result, Request $request): Response
    {
        if ($result instanceof Response) {
            return $result;
        }

        if (is_array($result)) {
            return Response::json($result);
        }

        if (is_string($result)) {
            return Response::html($result);
        }

        if ($result === null) {
            return Response::noContent();
        }

        throw new \RuntimeException('Route handler returned an unsupported response type.');
    }

    public function route(string $name, array $parameters = [], bool $absolute = false): string
    {
        if (!isset($this->named[$name])) {
            foreach ($this->routes as $route) {
                if ($route->name() === $name) {
                    $this->named[$name] = $route;
                    break;
                }
            }
        }

        if (!isset($this->named[$name])) {
            throw new \RuntimeException('Route not found: ' . $name);
        }

        $path = $this->named[$name]->buildPath($parameters);

        return ($absolute ? rtrim((string) config('app.url'), '/') : $this->basePath) . $path;
    }

    public function hasRoute(string $name): bool
    {
        if (isset($this->named[$name])) {
            return true;
        }

        foreach ($this->routes as $route) {
            if ($route->name() === $name) {
                return true;
            }
        }

        return false;
    }

    /** @return array<int, Route> */
    public function routes(): array
    {
        return $this->routes;
    }
}
