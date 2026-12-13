<?php

declare(strict_types=1);

namespace App\Core;

use Closure;

/**
 * Simple event dispatcher with priorities and wildcard-friendly ordering.
 */
class Events
{
    /** @var array<string, array<int, array<int, Closure>>> */
    private array $listeners = [];

    public function listen(string $event, Closure $listener, int $priority = 10): void
    {
        $this->listeners[$event][$priority][] = $listener;
    }

    public function dispatch(string $event, mixed $payload = null): mixed
    {
        if (!isset($this->listeners[$event])) {
            return $payload;
        }

        $priorities = $this->listeners[$event];
        krsort($priorities);

        foreach ($priorities as $listeners) {
            foreach ($listeners as $listener) {
                $result = $listener($payload, $event);

                if ($result !== null) {
                    $payload = $result;
                }
            }
        }

        return $payload;
    }

    /**
     * Filters transform a value as it passes through listeners; each listener
     * receives the current value and must return the (possibly modified) value.
     */
    public function filter(string $name, mixed $value, array $context = []): mixed
    {
        if (!isset($this->listeners['filter:' . $name])) {
            return $value;
        }

        $priorities = $this->listeners['filter:' . $name];
        ksort($priorities);

        foreach ($priorities as $listeners) {
            foreach ($listeners as $listener) {
                $value = $listener($value, $context);
            }
        }

        return $value;
    }

    public function remove(string $event): void
    {
        unset($this->listeners[$event], $this->listeners['filter:' . $event]);
    }

    public function hasListeners(string $event): bool
    {
        return !empty($this->listeners[$event]) || !empty($this->listeners['filter:' . $event]);
    }
}
