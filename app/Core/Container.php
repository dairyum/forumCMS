<?php

declare(strict_types=1);

namespace App\Core;

use Closure;
use ReflectionClass;
use ReflectionNamedType;
use RuntimeException;

/**
 * Minimal PSR-11 style dependency injection container with autowiring.
 */
final class Container
{
    /** @var array<string, Closure|object> */
    private array $bindings = [];

    /** @var array<string, object> */
    private array $instances = [];

    /** @var array<string, string> */
    private array $aliases = [];

    private static ?self $global = null;

    public function __construct()
    {
        self::$global = $this;
        $this->instances[self::class] = $this;
    }

    public static function getInstance(): self
    {
        if (self::$global === null) {
            self::$global = new self();
        }

        return self::$global;
    }

    public function bind(string $abstract, string|object $concrete): void
    {
        $this->bindings[$abstract] = $concrete;

        if (is_object($concrete) && !$concrete instanceof Closure) {
            $this->instances[$abstract] = $concrete;
        }
    }

    public function singleton(string $abstract, string|object $concrete): void
    {
        if ($concrete instanceof Closure) {
            $this->bindings[$abstract] = function () use ($concrete, $abstract) {
                if (!isset($this->instances[$abstract])) {
                    $this->instances[$abstract] = $concrete($this);
                }

                return $this->instances[$abstract];
            };

            return;
        }

        if (is_string($concrete)) {
            $this->bindings[$abstract] = $concrete;
            $this->instances[$abstract] = $this->build($concrete);

            return;
        }

        $this->instances[$abstract] = $concrete;
    }

    public function instance(string $abstract, object $instance): void
    {
        $this->instances[$abstract] = $instance;
    }

    public function alias(string $alias, string $abstract): void
    {
        $this->aliases[$alias] = $abstract;
    }

    public function has(string $abstract): bool
    {
        return isset($this->instances[$abstract])
            || isset($this->bindings[$abstract])
            || class_exists($abstract);
    }

    /**
     * @template T of object
     * @param class-string<T>|string $abstract
     * @return ($abstract is class-string<T> ? T : mixed)
     */
    public function make(string $abstract): mixed
    {
        $abstract = $this->aliases[$abstract] ?? $abstract;

        if (isset($this->instances[$abstract])) {
            return $this->instances[$abstract];
        }

        if (isset($this->bindings[$abstract])) {
            $binding = $this->bindings[$abstract];

            if ($binding instanceof Closure) {
                return $binding($this);
            }

            if (is_string($binding)) {
                return $this->build($binding);
            }

            return $binding;
        }

        if (!class_exists($abstract)) {
            throw new RuntimeException(sprintf('Container cannot resolve [%s].', $abstract));
        }

        return $this->build($abstract);
    }

    /**
     * @param class-string $class
     */
    public function build(string $class): object
    {
        $reflection = new ReflectionClass($class);

        if (!$reflection->isInstantiable()) {
            throw new RuntimeException(sprintf('[%s] is not instantiable.', $class));
        }

        $constructor = $reflection->getConstructor();

        if ($constructor === null || $constructor->getNumberOfParameters() === 0) {
            return new $class();
        }

        $arguments = [];

        foreach ($constructor->getParameters() as $parameter) {
            $type = $parameter->getType();

            if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                $dependency = $type->getName();

                try {
                    $arguments[] = $this->make($dependency);
                    continue;
                } catch (RuntimeException $exception) {
                    if ($parameter->allowsNull()) {
                        $arguments[] = null;
                        continue;
                    }

                    throw $exception;
                }
            }

            if ($parameter->isDefaultValueAvailable()) {
                $arguments[] = $parameter->getDefaultValue();
                continue;
            }

            if ($parameter->allowsNull()) {
                $arguments[] = null;
                continue;
            }

            throw new RuntimeException(sprintf(
                'Cannot resolve parameter $%s of [%s].',
                $parameter->getName(),
                $class
            ));
        }

        return $reflection->newInstanceArgs($arguments);
    }
}
