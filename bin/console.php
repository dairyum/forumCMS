<?php

declare(strict_types=1);

/**
 * NexusForum CLI console.
 *
 * Usage examples:
 *   php bin/console.php migrate
 *   php bin/console.php seed
 *   php bin/console.php install --name="My Forum" --url="http://localhost:8080" ...
 *   php bin/console.php cache:clear
 *   php bin/console.php cron
 */

$basePath = dirname(__DIR__);

require $basePath . '/bootstrap/autoload.php';

use App\Core\Application;
use App\Core\Config;
use App\Core\Database;
use App\Core\Env;
use App\Core\Gate;
use App\Services\InstallerService;
use App\Services\Migrator;

$command = $argv[1] ?? 'help';
$options = parseOptions(array_slice($argv, 2));

switch ($command) {
    case 'install':
        commandInstall($basePath, $options);
        break;

    case 'migrate':
        commandMigrate($basePath);
        break;

    case 'seed':
        commandSeed($basePath);
        break;

    case 'cache:clear':
        commandClearCache($basePath);
        break;

    case 'backup':
        commandBackup($basePath);
        break;

    case 'queue:work':
        commandQueueWork($basePath, (int) ($options['limit'] ?? 25));
        break;

    case 'cron':
        commandCron($basePath);
        break;

    case 'user:make-admin':
        commandMakeAdmin($basePath, $options);
        break;

    case 'installer:unlock':
        commandUnlockInstaller($basePath);
        break;

    case 'help':
    default:
        echo "NexusForum CLI\n\n";
        echo "Commands:\n";
        echo "  install              Run a CLI installation\n";
        echo "  migrate              Run pending migrations\n";
        echo "  seed                 Re-run default seeders (idempotent)\n";
        echo "  cache:clear          Clear the application cache\n";
        echo "  backup               Create a database backup archive\n";
        echo "  queue:work           Process queued notification emails (--limit=25)\n";
        echo "  cron                 Run due scheduled tasks\n";
        echo "  user:make-admin      Grant super administrator to a user\n";
        echo "  installer:unlock     Remove the installation lock (explicit admin action)\n";
        break;
}

exit(0);

/** @return array<string, string|bool> */
function parseOptions(array $arguments): array
{
    $options = [];

    foreach ($arguments as $argument) {
        if (str_starts_with($argument, '--')) {
            $argument = substr($argument, 2);

            if (str_contains($argument, '=')) {
                [$key, $value] = explode('=', $argument, 2);
                $options[$key] = $value;
            } else {
                $options[$argument] = true;
            }
        }
    }

    return $options;
}

function requireOption(array $options, string $key): string
{
    $value = $options[$key] ?? null;

    if (!is_string($value) || trim($value) === '') {
        fwrite(STDERR, "Missing required option --{$key}\n");
        exit(1);
    }

    return $value;
}

function bootApp(string $basePath): Application
{
    $app = new Application($basePath);
    $app->boot();

    return $app;
}

function commandInstall(string $basePath, array $options): void
{
    if (is_file($basePath . '/storage/installed.lock') && !isset($options['force'])) {
        fwrite(STDERR, "The application is already installed. Remove storage/installed.lock first.\n");
        exit(1);
    }

    $installer = new InstallerService($basePath);

    if (!$installer->requirementsPassed()) {
        fwrite(STDERR, "Server requirements are not met. Run the web installer to see details.\n");
        exit(1);
    }

    $input = [
        'site' => [
            'name' => requireOption($options, 'name'),
            'url' => requireOption($options, 'url'),
            'tagline' => (string) ($options['tagline'] ?? ''),
            'locale' => (string) ($options['locale'] ?? 'es'),
            'timezone' => (string) ($options['timezone'] ?? 'UTC'),
            'registration_enabled' => !isset($options['no-registration']),
            'email_verification' => !isset($options['no-email-verification']),
        ],
        'database' => [
            'host' => (string) ($options['db-host'] ?? '127.0.0.1'),
            'port' => (int) ($options['db-port'] ?? 3306),
            'database' => requireOption($options, 'db-name'),
            'username' => requireOption($options, 'db-user'),
            'password' => (string) ($options['db-pass'] ?? ''),
        ],
        'admin' => [
            'username' => requireOption($options, 'admin-user'),
            'email' => requireOption($options, 'admin-email'),
            'password' => requireOption($options, 'admin-pass'),
        ],
        'smtp' => [
            'host' => (string) ($options['smtp-host'] ?? ''),
            'port' => (int) ($options['smtp-port'] ?? 587),
            'username' => (string) ($options['smtp-user'] ?? ''),
            'password' => (string) ($options['smtp-pass'] ?? ''),
            'encryption' => (string) ($options['smtp-encryption'] ?? 'tls'),
            'from_address' => (string) ($options['mail-from'] ?? ''),
        ],
        'demo' => isset($options['demo']),
    ];

    try {
        $result = $installer->install($input);
        echo "Installation completed.\n";
        echo 'Admin user ID: ' . $result['admin_id'] . "\n";
        echo 'Migrations executed: ' . (count($result['migrations']) > 0 ? implode(', ', $result['migrations']) : 'none (already up to date)') . "\n";
        echo "Open the site: " . rtrim($input['site']['url'], '/') . "\n";
    } catch (Throwable $exception) {
        fwrite(STDERR, 'Installation failed: ' . $exception->getMessage() . "\n");
        exit(1);
    }
}

function commandMigrate(string $basePath): void
{
    $app = bootApp($basePath);
    $migrator = new Migrator($app->container()->make(Database::class), $basePath . '/database/migrations');
    $executed = $migrator->runPending();

    echo $executed === [] ? "Nothing to migrate.\n" : "Migrated: " . implode(', ', $executed) . "\n";
}

function commandSeed(string $basePath): void
{
    $app = bootApp($basePath);
    $pdo = $app->container()->make(Database::class)->pdo();
    $locale = 'es';

    (new \App\Database\Seeders\CoreSeeder($pdo))->run([
        'name' => (string) config('app.name', 'NexusForum'),
        'locale' => $locale,
        'timezone' => (string) config('app.timezone', 'UTC'),
    ]);

    echo "Default seeders executed.\n";
}

function commandClearCache(string $basePath): void
{
    $app = bootApp($basePath);
    $app->container()->make(\App\Core\Cache::class)->flush();

    foreach (glob($basePath . '/storage/cache/views/*.php') ?: [] as $file) {
        @unlink($file);
    }

    echo "Cache cleared.\n";
}

function commandBackup(string $basePath): void
{
    $app = bootApp($basePath);
    /** @var Config $config */
    $config = $app->container()->make(Config::class);
    $connection = (array) $config->get('database.connections.mysql');
    $backupDirectory = $basePath . '/storage/backups';

    if (!is_dir($backupDirectory) && !mkdir($backupDirectory, 0775, true) && !is_dir($backupDirectory)) {
        fwrite(STDERR, "Unable to create the backup directory.\n");
        exit(1);
    }

    $dumpCandidates = [
        dirname(PHP_BINARY) . '/../mysql/bin/mysqldump.exe',
        'C:/xampp/mysql/bin/mysqldump.exe',
        'mysqldump',
    ];

    $mysqldump = null;

    foreach ($dumpCandidates as $candidate) {
        if ($candidate === 'mysqldump' || is_file($candidate)) {
            $mysqldump = $candidate;
            break;
        }
    }

    if ($mysqldump === null) {
        fwrite(STDERR, "mysqldump was not found. Install MySQL client tools or dump manually.\n");
        exit(1);
    }

    $stamp = gmdate('Ymd-His');
    $sqlFile = $backupDirectory . '/nexusforum-' . $stamp . '.sql';
    $zipFile = $backupDirectory . '/nexusforum-' . $stamp . '.zip';

    $password = (string) ($connection['password'] ?? '');

    if ($password !== '') {
        putenv('MYSQL_PWD=' . $password);
    }

    $command = sprintf(
        '"%s" --host=%s --port=%d --user=%s --single-transaction --quick --default-character-set=utf8mb4 %s > "%s" 2>&1',
        str_replace('"', '', $mysqldump),
        escapeshellarg((string) $connection['host']),
        (int) $connection['port'],
        escapeshellarg((string) $connection['username']),
        escapeshellarg((string) $connection['database']),
        $sqlFile
    );

    exec($command, $output, $exitCode);

    if ($password !== '') {
        putenv('MYSQL_PWD');
    }

    if ($exitCode !== 0 || !is_file($sqlFile) || filesize($sqlFile) < 100) {
        @unlink($sqlFile);
        fwrite(STDERR, "Backup failed.\n" . implode("\n", $output) . "\n");
        exit(1);
    }

    $zip = new ZipArchive();

    if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        @unlink($sqlFile);
        fwrite(STDERR, "Unable to create the ZIP archive.\n");
        exit(1);
    }

    $zip->addFile($sqlFile, 'database.sql');
    $zip->addFromString('manifest.json', json_encode([
        'created_at' => gmdate('c'),
        'database' => $connection['database'],
        'version' => \App\Core\Application::VERSION,
        'note' => 'This archive contains the database only. Back up .env, storage/uploads, themes and plugins separately.',
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    $zip->close();
    @unlink($sqlFile);

    foreach (glob($backupDirectory . '/nexusforum-*.zip') ?: [] as $file) {
        if (filemtime($file) !== false && filemtime($file) < time() - (14 * 86400)) {
            @unlink($file);
        }
    }

    echo "Backup created: " . $zipFile . " (" . round(filesize($zipFile) / 1024) . " KB)\n";
    echo "Remember to back up .env, storage/uploads, themes and plugins separately.\n";
}

function commandCron(string $basePath): void
{
    $app = bootApp($basePath);
    $db = $app->container()->make(Database::class);

    $app->container()->make(\App\Core\RateLimiter::class)->purgeExpired();
    $db->execute('DELETE FROM login_attempts WHERE created_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY)');
    $db->execute('DELETE FROM notifications WHERE is_read = 1 AND read_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 90 DAY)');
    $db->execute('DELETE FROM user_tokens WHERE expires_at IS NOT NULL AND expires_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 7 DAY)');

    $tasks = $db->select(
        'SELECT * FROM scheduled_tasks WHERE is_active = 1 AND (next_run_at IS NULL OR next_run_at <= UTC_TIMESTAMP())'
    );

    if ($tasks === []) {
        echo "No due tasks. Housekeeping completed.\n";

        return;
    }

    foreach ($tasks as $task) {
        echo 'Running: ' . $task['name'] . "\n";
        $db->execute('UPDATE scheduled_tasks SET last_run_at = UTC_TIMESTAMP() WHERE id = ?', [(int) $task['id']]);
    }

    echo "Cron finished. (" . count($tasks) . " tasks)\n";
}

function commandQueueWork(string $basePath, int $limit = 25): void
{
    $app = bootApp($basePath);
    $db = $app->container()->make(Database::class);
    $mailer = $app->container()->make(\App\Services\Mailer::class);
    $limit = max(1, min(500, $limit));

    $jobs = $db->select(
        'SELECT * FROM jobs
         WHERE available_at <= UTC_TIMESTAMP()
           AND (reserved_at IS NULL OR reserved_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 10 MINUTE))
         ORDER BY id ASC LIMIT ' . $limit
    );

    if ($jobs === []) {
        echo "No queued jobs.\n";

        return;
    }

    $processed = 0;
    $failed = 0;

    foreach ($jobs as $job) {
        $db->execute('UPDATE jobs SET reserved_at = UTC_TIMESTAMP(), attempts = attempts + 1 WHERE id = ?', [(int) $job['id']]);
        $payload = json_decode((string) $job['payload'], true);

        try {
            if (!is_array($payload) || ($payload['type'] ?? '') !== 'notification_email') {
                throw new \RuntimeException('Unsupported job payload.');
            }

            $notificationId = (int) ($payload['notification_id'] ?? 0);
            $row = $db->first(
                'SELECT n.*, u.email, u.status, u.username, u.display_name
                 FROM notifications n JOIN users u ON u.id = n.user_id
                 WHERE n.id = ? LIMIT 1',
                [$notificationId]
            );

            if ($row === null || $row['status'] !== 'active') {
                $db->execute('DELETE FROM jobs WHERE id = ?', [(int) $job['id']]);
                continue;
            }

            $url = (string) ($row['url'] ?? '/');
            $absolute = str_starts_with($url, 'http') ? $url : rtrim((string) config('app.url'), '/') . '/' . ltrim($url, '/');
            $sent = $mailer->sendTemplate((string) $row['email'], 'notification', [
                'subject' => (string) $row['title'],
                'title' => (string) $row['title'],
                'body' => (string) ($row['body'] ?? ''),
                'url' => $absolute,
                'siteName' => (string) setting('site.name', config('app.name')),
            ]);

            if (!$sent) {
                throw new \RuntimeException('Mailer failed to send notification.');
            }

            $db->execute('DELETE FROM jobs WHERE id = ?', [(int) $job['id']]);
            $processed++;
        } catch (Throwable $exception) {
            $failed++;
            $attempts = (int) $job['attempts'] + 1;

            if ($attempts >= 3) {
                $db->insert('failed_jobs', [
                    'uuid' => \App\Core\Str::uuid(),
                    'payload' => (string) $job['payload'],
                    'exception' => mb_substr($exception->getMessage(), 0, 65535),
                    'failed_at' => utc_now(),
                ]);
                $db->execute('DELETE FROM jobs WHERE id = ?', [(int) $job['id']]);
            } else {
                $db->execute(
                    'UPDATE jobs SET reserved_at = NULL, available_at = DATE_ADD(UTC_TIMESTAMP(), INTERVAL 5 MINUTE) WHERE id = ?',
                    [(int) $job['id']]
                );
            }
        }
    }

    echo "Queue finished. Processed: {$processed}, failed: {$failed}.\n";
}

function commandMakeAdmin(string $basePath, array $options): void
{
    $login = requireOption($options, 'user');
    $app = bootApp($basePath);
    $db = $app->container()->make(Database::class);
    $column = str_contains($login, '@') ? 'email' : 'username';
    $user = $db->first('SELECT id FROM users WHERE ' . $column . ' = ?', [$login]);

    if ($user === null) {
        fwrite(STDERR, "User not found.\n");
        exit(1);
    }

    $roleId = $db->scalar('SELECT id FROM roles WHERE slug = ?', ['superadministrator']);
    $db->execute('UPDATE users SET is_super_admin = 1, role_id = ? WHERE id = ?', [$roleId, (int) $user['id']]);
    echo "User promoted to super administrator.\n";
}

function commandUnlockInstaller(string $basePath): void
{
    @unlink($basePath . '/storage/installed.lock');
    echo "Installer lock removed. Set APP_INSTALLED=false in .env to run the installer again.\n";
}
