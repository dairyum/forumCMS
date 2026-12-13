<?php

declare(strict_types=1);

/**
 * Router for PHP's built-in development server:
 * php -S 127.0.0.1:8080 -t public public/router.php
 */

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__ . $uri;

if ($uri !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/index.php';
