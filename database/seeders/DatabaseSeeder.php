<?php

declare(strict_types=1);

namespace App\Database\Seeders;

use PDO;

final class DatabaseSeeder
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function run(array $site = [], bool $demo = false, int $adminUserId = 0): void
    {
        (new CoreSeeder($this->pdo))->run($site);

        if ($demo && $adminUserId > 0) {
            (new DemoSeeder($this->pdo))->run($adminUserId, (string) ($site['locale'] ?? 'es'));
        }
    }
}
