<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'name' => Env::get('APP_NAME', 'NexusForum'),
    'env' => Env::get('APP_ENV', 'production'),
    'debug' => Env::bool('APP_DEBUG', false),
    'url' => rtrim((string) Env::get('APP_URL', 'http://localhost'), '/'),
    'key' => Env::get('APP_KEY', ''),
    'locale' => Env::get('APP_LOCALE', 'es'),
    'fallback_locale' => Env::get('APP_FALLBACK_LOCALE', 'en'),
    'timezone' => Env::get('APP_TIMEZONE', 'UTC'),
    'installed' => Env::bool('APP_INSTALLED', false),
    'version' => '1.0.0',
];
