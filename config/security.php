<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'force_https' => Env::bool('FORCE_HTTPS', false),
    'trusted_proxies' => array_values(array_filter(array_map('trim', explode(',', (string) Env::get('TRUSTED_PROXIES', ''))))),
    'password' => [
        'algo' => defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT,
        'options' => defined('PASSWORD_ARGON2ID')
            ? ['memory_cost' => 65536, 'time_cost' => 4, 'threads' => 2]
            : ['cost' => 12],
    ],
    'session_regenerate_minutes' => 15,
    'max_login_attempts' => 5,
    'lockout_minutes' => 15,
    'registration_enabled' => Env::bool('REGISTRATION_ENABLED', true),
    'email_verification_required' => Env::bool('EMAIL_VERIFICATION_REQUIRED', true),
    'captcha_driver' => Env::get('CAPTCHA_DRIVER', 'none'),
    'turnstile_site_key' => Env::get('TURNSTILE_SITE_KEY', ''),
    'turnstile_secret' => Env::get('TURNSTILE_SECRET', ''),
    'upload' => [
        'max_size' => 10 * 1024 * 1024,
        'allowed_extensions' => [
            'jpg', 'jpeg', 'png', 'gif', 'webp',
            'pdf', 'txt', 'md', 'zip', 'rar', '7z',
            'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
            'mp3', 'mp4', 'webm', 'ogg',
        ],
        'blocked_extensions' => [
            'php', 'php3', 'php4', 'php5', 'phtml', 'phar',
            'exe', 'com', 'bat', 'cmd', 'sh', 'ps1', 'vbs', 'js', 'html', 'htm', 'svg',
        ],
    ],
];
