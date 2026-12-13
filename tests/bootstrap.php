<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap/autoload.php';

$composer = dirname(__DIR__) . '/vendor/autoload.php';

if (is_file($composer)) {
    require $composer;
}

date_default_timezone_set('UTC');

\App\Core\Env::load(dirname(__DIR__) . '/.env');

error_reporting(E_ALL);
ini_set('display_errors', '1');
