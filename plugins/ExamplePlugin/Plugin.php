<?php

declare(strict_types=1);

/**
 * Example NexusForum plugin entry point.
 *
 * The entry file must return a callable that receives the application
 * container and the event dispatcher. Plugins execute with application
 * privileges: install only trusted packages.
 */

use App\Core\Container;
use App\Core\Events;

return static function (Container $container, Events $events): void {
    $events->listen('filter:theme.footer', static function (string $html): string {
        $label = e(__('nav.forums'));

        return $html . '<span class="badge" style="margin-left:8px" title="Example Plugin"><i class="fa-solid fa-puzzle-piece" aria-hidden="true"></i> Example Plugin active</span>';
    });

    $events->listen('app.booted', static function () use ($events): void {
        $events->listen('post.created', static function (array $payload): void {
            // Real plugins can inspect payloads or enqueue work here.
        });
    });
};
