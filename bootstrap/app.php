<?php

declare(strict_types=1);

use App\Core\Application;

$basePath = dirname(__DIR__);

$app = new Application($basePath);

return $app;
