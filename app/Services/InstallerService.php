<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Env;
use App\Database\Seeders\CoreSeeder;
use App\Database\Seeders\DemoSeeder;
use DateTimeZone;
use PDO;
use PDOException;
use RuntimeException;

/**
 * Web installer backend. Operates with a direct PDO connection because the
 * application environment file does not exist yet.
 */
class InstallerService
{
    public function __construct(private readonly string $basePath)
    {
    }

    /** @return array<int, array{name: string, ok: bool, optional: bool, detail: string}> */
    public function requirements(): array
    {
        $checks = [];

        $checks[] = [
            'name' => 'PHP >= 8.2',
            'ok' => version_compare(PHP_VERSION, '8.2.0', '>='),
            'optional' => false,
            'detail' => PHP_VERSION,
        ];

        $requiredExtensions = ['pdo', 'pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'json', 'ctype'];
        $optionalExtensions = ['curl', 'gd', 'zip', 'intl', 'redis'];

        foreach ($requiredExtensions as $extension) {
            $checks[] = [
                'name' => 'Extension: ' . $extension,
                'ok' => extension_loaded($extension),
                'optional' => false,
                'detail' => extension_loaded($extension) ? 'loaded' : 'missing',
            ];
        }

        foreach ($optionalExtensions as $extension) {
            $checks[] = [
                'name' => 'Extension: ' . $extension,
                'ok' => extension_loaded($extension),
                'optional' => true,
                'detail' => extension_loaded($extension) ? 'loaded' : 'optional',
            ];
        }

        $writable = [
            '.env (project root)' => $this->basePath,
            'storage/cache' => $this->basePath . '/storage/cache',
            'storage/logs' => $this->basePath . '/storage/logs',
            'storage/sessions' => $this->basePath . '/storage/sessions',
            'storage/uploads' => $this->basePath . '/storage/uploads',
            'storage/backups' => $this->basePath . '/storage/backups',
            'public/media' => $this->basePath . '/public/media',
        ];

        foreach ($writable as $label => $path) {
            $checks[] = [
                'name' => 'Writable: ' . $label,
                'ok' => is_dir($path) ? is_writable($path) : is_writable(dirname($path)),
                'optional' => false,
                'detail' => is_dir($path) ? 'directory' : 'missing',
            ];
        }

        return $checks;
    }

    public function requirementsPassed(): bool
    {
        foreach ($this->requirements() as $check) {
            if (!$check['ok'] && !$check['optional']) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array{host: string, port: int, database: string, username: string, password: string} $config
     */
    public function testConnection(array $config, bool $createDatabase = true): PDO
    {
        $database = $this->validateDatabaseName($config['database']);
        $host = $this->validateHost($config['host']);
        $port = (int) $config['port'];

        if ($port < 1 || $port > 65535) {
            throw new RuntimeException('Invalid database port.');
        }

        $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $host, $port);

        try {
            $pdo = new PDO($dsn, $config['username'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 5,
            ]);
        } catch (PDOException $exception) {
            throw new RuntimeException('Database connection failed: ' . $this->sanitizePdoMessage($exception->getMessage()));
        }

        $exists = $pdo->prepare('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
        $exists->execute([$database]);

        if ($exists->fetchColumn() === false) {
            if (!$createDatabase) {
                throw new RuntimeException('Database does not exist.');
            }

            try {
                $pdo->exec('CREATE DATABASE `' . $database . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            } catch (PDOException $exception) {
                throw new RuntimeException('Could not create the database. Create it manually or use an account with CREATE DATABASE privileges.');
            }
        }

        $pdo->exec('USE `' . $database . '`');

        $tables = (int) $pdo->query('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ' . $pdo->quote($database))->fetchColumn();
        $hasMigrations = (int) $pdo->query(
            'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ' . $pdo->quote($database) . " AND TABLE_NAME = 'migrations'"
        )->fetchColumn();

        if ($tables > 0 && $hasMigrations === 0) {
            throw new RuntimeException('The selected database is not empty and does not look like a NexusForum installation. Choose an empty database.');
        }

        return $pdo;
    }

    /**
     * @param array<string, mixed> $input
     * @return array{admin_id: int, migrations: array<int, string>}
     */
    public function install(array $input): array
    {
        $site = $input['site'];
        $database = $input['database'];
        $admin = $input['admin'];
        $smtp = $input['smtp'] ?? [];
        $demo = (bool) ($input['demo'] ?? false);

        $this->validateSite($site);
        $this->validateAdmin($admin);

        if (is_file($this->basePath . '/storage/installer.lock') && is_file($this->basePath . '/storage/installed.lock')) {
            throw new RuntimeException('The application is already installed.');
        }

        $pdo = $this->testConnection($database, true);

        $env = $this->buildEnvironment($site, $database, $smtp);
        $backup = null;

        if (is_file($this->basePath . '/.env')) {
            $backup = $this->basePath . '/.env.backup-' . date('YmdHis');
            @copy($this->basePath . '/.env', $backup);
        }

        Env::write($this->basePath . '/.env', $env);

        try {
            $db = new Database(new Config($this->basePath . '/config'));
            $db->usePdo($pdo);

            $migrator = new Migrator($db, $this->basePath . '/database/migrations');
            $migrations = $migrator->runPending();

            $seedSite = [
                'name' => (string) $site['name'],
                'tagline' => (string) ($site['tagline'] ?? ''),
                'description' => (string) ($site['description'] ?? ''),
                'locale' => (string) ($site['locale'] ?? 'es'),
                'timezone' => (string) ($site['timezone'] ?? 'UTC'),
                'registration_enabled' => (bool) ($site['registration_enabled'] ?? true),
                'email_verification' => (bool) ($site['email_verification'] ?? true),
            ];

            (new CoreSeeder($pdo))->run($seedSite);
            $adminId = $this->createAdmin($pdo, $admin, (string) ($site['locale'] ?? 'es'));

            if ($demo) {
                (new DemoSeeder($pdo))->run($adminId, (string) ($site['locale'] ?? 'es'));
            }

            $this->writeLock($site);
        } catch (\Throwable $exception) {
            if ($backup !== null) {
                @copy($backup, $this->basePath . '/.env');
            } else {
                @unlink($this->basePath . '/.env');
            }

            throw new RuntimeException('Installation failed: ' . $exception->getMessage(), 0, $exception);
        }

        return ['admin_id' => $adminId, 'migrations' => $migrations];
    }

    private function validateSite(array $site): void
    {
        $name = trim((string) ($site['name'] ?? ''));

        if ($name === '' || mb_strlen($name) > 120) {
            throw new RuntimeException('Site name is required (max 120 characters).');
        }

        $url = (string) ($site['url'] ?? '');

        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new RuntimeException('A valid site URL is required.');
        }

        $timezone = (string) ($site['timezone'] ?? 'UTC');

        try {
            new DateTimeZone($timezone);
        } catch (\Throwable) {
            throw new RuntimeException('Invalid timezone.');
        }

        $locale = (string) ($site['locale'] ?? 'es');

        if (!in_array($locale, ['es', 'en'], true)) {
            throw new RuntimeException('Unsupported locale.');
        }
    }

    private function validateAdmin(array $admin): void
    {
        $username = trim((string) ($admin['username'] ?? ''));
        $email = trim((string) ($admin['email'] ?? ''));
        $password = (string) ($admin['password'] ?? '');

        if (preg_match('/^[a-zA-Z0-9_.-]{3,30}$/', $username) !== 1) {
            throw new RuntimeException('Administrator username must be 3-30 characters and use letters, numbers, dots, dashes or underscores.');
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('A valid administrator email is required.');
        }

        if (mb_strlen($password) < 10 || !preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
            throw new RuntimeException('Administrator password must be at least 10 characters and include upper case, lower case and numbers.');
        }
    }

    /** @param array<string, mixed> $site @param array<string, mixed> $database */
    private function buildEnvironment(array $site, array $database, array $smtp): array
    {
        $url = rtrim((string) $site['url'], '/');
        $secure = str_starts_with(strtolower($url), 'https://');

        return [
            'APP_NAME' => (string) $site['name'],
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'false',
            'APP_URL' => $url,
            'APP_KEY' => 'base64:' . base64_encode(random_bytes(32)),
            'APP_LOCALE' => (string) ($site['locale'] ?? 'es'),
            'APP_FALLBACK_LOCALE' => 'en',
            'APP_TIMEZONE' => (string) ($site['timezone'] ?? 'UTC'),
            'APP_INSTALLED' => 'true',
            'DB_HOST' => (string) $database['host'],
            'DB_PORT' => (string) (int) $database['port'],
            'DB_DATABASE' => (string) $database['database'],
            'DB_USERNAME' => (string) $database['username'],
            'DB_PASSWORD' => (string) $database['password'],
            'CACHE_DRIVER' => 'file',
            'SESSION_DRIVER' => 'file',
            'QUEUE_DRIVER' => 'database',
            'SESSION_LIFETIME' => '7200',
            'SESSION_SECURE' => $secure ? 'true' : 'false',
            'REDIS_HOST' => '127.0.0.1',
            'REDIS_PORT' => '6379',
            'REDIS_PASSWORD' => '',
            'MAIL_DRIVER' => !empty($smtp['host']) ? 'smtp' : 'mail',
            'MAIL_HOST' => (string) ($smtp['host'] ?? ''),
            'MAIL_PORT' => (string) ($smtp['port'] ?? 587),
            'MAIL_USERNAME' => (string) ($smtp['username'] ?? ''),
            'MAIL_PASSWORD' => (string) ($smtp['password'] ?? ''),
            'MAIL_ENCRYPTION' => (string) ($smtp['encryption'] ?? 'tls'),
            'MAIL_FROM_ADDRESS' => (string) ($smtp['from_address'] ?? $site['email'] ?? 'no-reply@localhost'),
            'MAIL_FROM_NAME' => (string) $site['name'],
            'FILESYSTEM_DRIVER' => 'local',
            'REGISTRATION_ENABLED' => !empty($site['registration_enabled']) ? 'true' : 'false',
            'EMAIL_VERIFICATION_REQUIRED' => !empty($site['email_verification']) ? 'true' : 'false',
            'CAPTCHA_DRIVER' => 'none',
            'TRUSTED_PROXIES' => '',
            'FORCE_HTTPS' => $secure ? 'true' : 'false',
        ];
    }

    /** @param array<string, mixed> $admin */
    private function createAdmin(PDO $pdo, array $admin, string $locale): int
    {
        $username = trim((string) $admin['username']);
        $email = strtolower(trim((string) $admin['email']));

        $existing = $pdo->prepare('SELECT id, is_super_admin FROM users WHERE email = ? OR username = ? LIMIT 1');
        $existing->execute([$email, $username]);
        $row = $existing->fetch();

        if ($row !== false) {
            if ((int) $row['is_super_admin'] === 1) {
                return (int) $row['id'];
            }

            throw new RuntimeException('The administrator email or username is already in use.');
        }

        $roleId = $pdo->prepare('SELECT id FROM roles WHERE slug = ?');
        $roleId->execute(['superadministrator']);
        $superRole = $roleId->fetchColumn();

        if ($superRole === false) {
            throw new RuntimeException('Superadministrator role is missing. Seeders did not run correctly.');
        }

        $statement = $pdo->prepare(
            'INSERT INTO users (username, email, password_hash, display_name, role_id, status, is_super_admin,
                email_verified_at, locale, registered_ip, created_at)
             VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?)'
        );
        $statement->execute([
            $username,
            $email,
            password_hash((string) $admin['password'], defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT),
            $username,
            (int) $superRole,
            'active',
            gmdate('Y-m-d H:i:s'),
            $locale,
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            gmdate('Y-m-d H:i:s'),
        ]);

        $adminId = (int) $pdo->lastInsertId();

        $pdo->prepare('INSERT INTO user_profiles (user_id, created_at) VALUES (?, ?)')
            ->execute([$adminId, gmdate('Y-m-d H:i:s')]);
        $pdo->prepare('INSERT INTO user_preferences (user_id, locale, theme, show_online) VALUES (?, ?, NULL, 1)')
            ->execute([$adminId, $locale]);

        return $adminId;
    }

    private function writeLock(array $site): void
    {
        $lock = [
            'installed_at' => gmdate('c'),
            'version' => '1.0.0',
            'site' => (string) $site['name'],
            'language' => (string) ($site['locale'] ?? 'es'),
        ];

        file_put_contents(
            $this->basePath . '/storage/installed.lock',
            json_encode($lock, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );
    }

    private function validateDatabaseName(string $name): string
    {
        if (preg_match('/^[a-zA-Z0-9_]{1,64}$/', $name) !== 1) {
            throw new RuntimeException('Invalid database name. Use letters, numbers and underscores only.');
        }

        return $name;
    }

    private function validateHost(string $host): string
    {
        if (preg_match('/^[a-zA-Z0-9.\-_:]{1,255}$/', $host) !== 1) {
            throw new RuntimeException('Invalid database host.');
        }

        return $host;
    }

    private function sanitizePdoMessage(string $message): string
    {
        return preg_replace('/SQLSTATE\[[^\]]+\][^:]*: /', '', $message) ?? $message;
    }
}
