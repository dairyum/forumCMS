<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'driver' => Env::get('FILESYSTEM_DRIVER', 'local'),
    'uploads_path' => base_path('storage/uploads'),
    'public_media_path' => base_path('public/media'),
    'public_media_url' => '/media',
    'queue_driver' => Env::get('QUEUE_DRIVER', 'database'),
];
