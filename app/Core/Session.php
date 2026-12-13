<?php

declare(strict_types=1);

namespace App\Core;

/**
 * File-backed application session with flash messages, CSRF token and
 * persistence for user "remember me" tokens (handled by Auth).
 */
final class Session
{
    private bool $started = false;
    private string $name;
    private int $lifetime;
    private bool $secure;

    public function __construct(
        private readonly Config $config,
        private readonly string $storagePath
    ) {
        $this->name = (string) $config->get('session.cookie', 'nexusforum_session');
        $this->lifetime = (int) $config->get('session.lifetime', 7200);
        $this->secure = (bool) $config->get('session.secure', false);

        if (!is_dir($storagePath)) {
            @mkdir($storagePath, 0775, true);
        }
    }

    public function start(): void
    {
        if ($this->started || session_status() === PHP_SESSION_ACTIVE) {
            $this->started = true;

            return;
        }

        if (headers_sent()) {
            return;
        }

        session_name($this->name);
        session_save_path($this->storagePath);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.gc_maxlifetime', (string) $this->lifetime);
        ini_set('session.cookie_samesite', 'Lax');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $this->secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();

        if (!isset($_SESSION['__created_at'])) {
            $_SESSION['__created_at'] = time();
            $_SESSION['__fingerprint'] = $this->fingerprint();
        } elseif ($this->shouldRotate()) {
            $this->regenerate();
        }

        $this->started = true;
    }

    private function fingerprint(): string
    {
        $agent = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

        return hash('sha256', $agent . '|' . (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    }

    private function shouldRotate(): bool
    {
        $created = (int) ($_SESSION['__created_at'] ?? time());
        $rotated = (int) ($_SESSION['__rotated_at'] ?? $created);

        if (time() - $created > $this->lifetime) {
            $this->invalidate();
            $this->start();

            return false;
        }

        return time() - $rotated > 900;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->start();

        return $_SESSION[$key] ?? $default;
    }

    public function put(string $key, mixed $value): void
    {
        $this->start();
        $_SESSION[$key] = $value;
    }

    public function has(string $key): bool
    {
        $this->start();

        return array_key_exists($key, $_SESSION);
    }

    public function forget(string $key): void
    {
        $this->start();
        unset($_SESSION[$key]);
    }

    public function pull(string $key, mixed $default = null): mixed
    {
        $value = $this->get($key, $default);
        $this->forget($key);

        return $value;
    }

    public function flash(string $key, mixed $value): void
    {
        $this->start();
        $_SESSION['__flash'][$key] = $value;
    }

    public function getFlash(string $key, mixed $default = null): mixed
    {
        $this->start();

        if (!isset($_SESSION['__flash'][$key])) {
            return $default;
        }

        $value = $_SESSION['__flash'][$key];
        unset($_SESSION['__flash'][$key]);

        return $value;
    }

    public function hasFlash(string $key): bool
    {
        $this->start();

        return isset($_SESSION['__flash'][$key]);
    }

    /** @return array<string, mixed> */
    public function allFlash(): array
    {
        $this->start();
        $flash = $_SESSION['__flash'] ?? [];
        unset($_SESSION['__flash']);

        return $flash;
    }

    public function id(): string
    {
        $this->start();

        return session_id() ?: '';
    }

    public function regenerate(bool $deleteOld = true): void
    {
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id($deleteOld);
            $_SESSION['__rotated_at'] = time();
        }
    }

    public function invalidate(): void
    {
        $this->start();
        $_SESSION = [];

        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }

        $_SESSION['__created_at'] = time();
        $_SESSION['__rotated_at'] = time();
        $_SESSION['__fingerprint'] = $this->fingerprint();
    }

    public function destroy(): void
    {
        $this->start();
        $_SESSION = [];

        if (session_status() === PHP_SESSION_ACTIVE) {
            $params = session_get_cookie_params();

            if (!headers_sent()) {
                setcookie($this->name, '', [
                    'expires' => time() - 42000,
                    'path' => $params['path'],
                    'domain' => $params['domain'],
                    'secure' => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Lax',
                ]);
                session_destroy();
            }
        }

        $this->started = false;
    }

    public function csrfToken(): string
    {
        $this->start();

        if (empty($_SESSION['__csrf'])) {
            $_SESSION['__csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['__csrf'];
    }

    public function regenerateCsrf(): string
    {
        $this->start();
        $_SESSION['__csrf'] = bin2hex(random_bytes(32));

        return $_SESSION['__csrf'];
    }

    public function validateCsrf(?string $token): bool
    {
        $stored = $this->get('__csrf');

        return is_string($stored) && is_string($token) && $token !== '' && hash_equals($stored, $token);
    }

    public function started(): bool
    {
        return $this->started;
    }

    public function cookieName(): string
    {
        return $this->name;
    }

    public function lifetime(): int
    {
        return $this->lifetime;
    }
}
