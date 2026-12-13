<?php

declare(strict_types=1);

/**
 * NexusForum CMS - Front Controller
 *
 * The public/ directory is the only web-accessible entry point.
 */

define('NEXUS_START', microtime(true));

$basePath = dirname(__DIR__);

require $basePath . '/bootstrap/autoload.php';

$app = require $basePath . '/bootstrap/app.php';

$app->run();
