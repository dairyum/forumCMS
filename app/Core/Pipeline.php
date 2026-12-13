<?php

declare(strict_types=1);

namespace App\Core;

use Closure;

class Pipeline
{
    /** @var array<int, string|object> */
    private array $middleware = [];

    private ?Request $request = null;

    public function __construct(private readonly Container $container)
    {
    }

    public function send(Request $request): self
    {
        $this->request = $request;

        return $this;
    }

    /** @param array<int, string|object> $middleware */
    public function through(array $middleware): self
    {
        $this->middleware = $middleware;

        return $this;
    }

    public function then(Closure $destination): Response
    {
        $pipeline = array_reduce(
            array_reverse($this->middleware),
            function (Closure $next, string|object $middleware): Closure {
                return function (Request $request) use ($middleware, $next): Response {
                    $instance = is_object($middleware) ? $middleware : $this->container->make($middleware);

                    if (!method_exists($instance, 'handle')) {
                        throw new \RuntimeException(sprintf(
                            'Middleware [%s] has no handle() method.',
                            is_object($instance) ? $instance::class : (string) $middleware
                        ));
                    }

                    return $instance->handle($request, $next);
                };
            },
            $destination
        );

        if ($this->request === null) {
            throw new \RuntimeException('Pipeline request was not set.');
        }

        return $pipeline($this->request);
    }
}
