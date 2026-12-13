<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'driver' => Env::get('CACHE_DRIVER', 'file'),
    'path' => base_path('storage/cache'),
    'prefix' => 'nexus_',
    'ttl' => 3600,
    'redis' => [
        'host' => Env::get('REDIS_HOST', '127.0.0.1'),
        'port' => Env::int('REDIS_PORT', 6379),
        'password' => Env::get('REDIS_PASSWORD', ''),
        'database' => Env::int('REDIS_DB', 0),
    ],
];
