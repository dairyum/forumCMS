<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'cookie' => 'nexusforum_session',
    'lifetime' => Env::int('SESSION_LIFETIME', 7200),
    'secure' => Env::bool('SESSION_SECURE', false),
    'same_site' => 'Lax',
    'driver' => Env::get('SESSION_DRIVER', 'file'),
];
