<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'api_prefix' => 'v1',
    'rate_limit' => 60,
    'rate_window' => 60,
    'cors' => [
        'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string) Env::get('CORS_ALLOWED_ORIGINS', ''))))),
        'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
        'allowed_headers' => ['Content-Type', 'Authorization', 'X-CSRF-TOKEN', 'X-Requested-With', 'Accept'],
        'max_age' => 86400,
    ],
];
