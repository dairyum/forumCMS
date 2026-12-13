<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'driver' => Env::get('MAIL_DRIVER', 'smtp'),
    'host' => Env::get('MAIL_HOST', ''),
    'port' => Env::int('MAIL_PORT', 587),
    'username' => Env::get('MAIL_USERNAME', ''),
    'password' => Env::get('MAIL_PASSWORD', ''),
    'encryption' => Env::get('MAIL_ENCRYPTION', 'tls'),
    'from_address' => Env::get('MAIL_FROM_ADDRESS', 'no-reply@localhost'),
    'from_name' => Env::get('MAIL_FROM_NAME', Env::get('APP_NAME', 'NexusForum')),
];
