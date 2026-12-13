<?php

declare(strict_types=1);

/**
 * Manual installer smoke test. Requires the development server running on
 * $baseUrl and MySQL root access. It creates and drops a temporary database.
 *
 * Usage: php bin/installer-smoke.php [baseUrl]
 */

$baseUrl = rtrim($argv[1] ?? 'http://127.0.0.1:8080', '/');
$cookieJar = sys_get_temp_dir() . '/nexus-installer-cookies-' . bin2hex(random_bytes(4)) . '.txt';
$database = 'nexusforum_install_test';

$pdo = new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$pdo->exec('DROP DATABASE IF EXISTS `' . $database . '`');

function http(string $url, ?array $post = null, string $cookieJar = ''): array
{
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_COOKIEJAR => $cookieJar,
        CURLOPT_COOKIEFILE => $cookieJar,
        CURLOPT_TIMEOUT => 120,
        CURLOPT_HEADER => false,
    ]);

    if ($post !== null) {
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($post));
    }

    $body = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $error = curl_error($curl);
    curl_close($curl);

    if ($body === false) {
        fwrite(STDERR, "HTTP error: {$error}\n");
        exit(1);
    }

    return [$status, (string) $body];
}

function token(string $html): string
{
    if (preg_match('/name="_token" value="([^"]+)"/', $html, $matches) !== 1) {
        fwrite(STDERR, "CSRF token not found.\n");
        exit(1);
    }

    return $matches[1];
}

function check(string $label, array $result, string $marker): void
{
    [$status, $body] = $result;

    if ($status !== 200 || ($marker !== '' && stripos($body, $marker) === false)) {
        fwrite(STDERR, "FAILED: {$label} (HTTP {$status})\n");
        $text = strip_tags($body);
        fwrite(STDERR, substr(preg_replace('/\s+/', ' ', $text) ?? '', 0, 1200) . "\n");
        exit(1);
    }

    echo "OK: {$label}\n";
}

[$status, $body] = http($baseUrl . '/install', null, $cookieJar);
check('welcome', [$status, $body], 'NexusForum');

$result = http($baseUrl . '/install/language', ['_token' => token($body), 'locale' => 'en'], $cookieJar);
check('language', $result, 'Requirements');

$result = http($baseUrl . '/install/requirements', ['_token' => token($result[1])], $cookieJar);
check('requirements', $result, 'Database configuration');

$result = http($baseUrl . '/install/database', [
    '_token' => token($result[1]),
    'host' => '127.0.0.1',
    'port' => '3306',
    'database' => $database,
    'username' => 'root',
    'password' => '',
], $cookieJar);
check('database', $result, 'Site configuration');

$result = http($baseUrl . '/install/site', [
    '_token' => token($result[1]),
    'name' => 'Installer Test Forum',
    'url' => $baseUrl,
    'tagline' => 'Installer smoke test',
    'locale' => 'en',
    'timezone' => 'UTC',
    'registration_enabled' => '1',
], $cookieJar);
check('site', $result, 'Administrator account');

$result = http($baseUrl . '/install/admin', [
    '_token' => token($result[1]),
    'username' => 'installadmin',
    'email' => 'installer@example.test',
    'password' => 'Installer2026Test!',
    'password_confirmation' => 'Installer2026Test!',
], $cookieJar);
check('admin', $result, 'Email configuration');

$result = http($baseUrl . '/install/mail', [
    '_token' => token($result[1]),
    'host' => '',
    'port' => '587',
    'username' => '',
    'password' => '',
    'encryption' => 'tls',
    'from_address' => '',
], $cookieJar);
check('mail', $result, 'Demo data');

$result = http($baseUrl . '/install/finish', [
    '_token' => token($result[1]),
    'demo' => '1',
], $cookieJar);
check('finish', $result, 'Your community is ready');

$checkPdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=' . $database . ';charset=utf8mb4', 'root', '');
$tables = (int) $checkPdo->query('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ' . $checkPdo->quote($database))->fetchColumn();
$users = (int) $checkPdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$topics = (int) $checkPdo->query('SELECT COUNT(*) FROM topics')->fetchColumn();
$locked = is_file(dirname(__DIR__) . '/storage/installed.lock');

echo "DATABASE TABLES: {$tables}\n";
echo "USERS: {$users}\n";
echo "TOPICS: {$topics}\n";
echo 'LOCK: ' . ($locked ? 'yes' : 'no') . "\n";

@unlink($cookieJar);

if ($tables < 40 || $users < 3 || $topics < 1 || !$locked) {
    fwrite(STDERR, "Installer verification failed.\n");
    exit(1);
}

echo "INSTALLER SMOKE TEST PASSED\n";
