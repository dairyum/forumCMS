<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

/**
 * Session-backed authentication with hashed remember tokens, remote session
 * revocation and transparent password rehash.
 */
class Auth
{
    private ?array $user = null;
    private bool $resolved = false;

    private const REMEMBER_COOKIE = 'nexusforum_remember';

    public function __construct(
        private readonly Database $db,
        private readonly Session $session,
        private readonly Config $config,
        private readonly Events $events,
        private readonly Logger $logger
    ) {
    }

    /** @return array<string, mixed>|null */
    public function user(): ?array
    {
        if ($this->resolved) {
            return $this->user;
        }

        $this->resolved = true;

        try {
            $this->session->start();

            $userId = $this->session->get('__auth_id');

            if (is_int($userId) || (is_string($userId) && ctype_digit($userId))) {
                $user = $this->loadUser((int) $userId);

                if ($user !== null && $this->isSessionRevoked($user)) {
                    $this->forgetSession();
                    $user = null;
                }

                if ($user !== null && !$this->isActive($user)) {
                    $this->forgetSession();
                    $user = null;
                }

                if ($user !== null) {
                    $this->touchSession();
                    $this->touchActivity($user);

                    return $this->user = $user;
                }
            }

            $remembered = $this->attemptRememberLogin();

            return $this->user = $remembered;
        } catch (Throwable $exception) {
            $this->logger->warning('Auth resolution failed: {message}', ['message' => $exception->getMessage()]);

            return null;
        }
    }

    public function id(): ?int
    {
        $user = $this->user();

        return $user !== null ? (int) $user['id'] : null;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function guest(): bool
    {
        return $this->user() === null;
    }

    /**
     * @return array<string, mixed>|false
     */
    public function attempt(string $login, string $password, bool $remember = false, ?string $ip = null): array|false
    {
        $login = trim($login);
        $field = str_contains($login, '@') ? 'email' : 'username';
        $user = $this->db->first(
            'SELECT * FROM users WHERE ' . $field . ' = ? LIMIT 1',
            [$field === 'email' ? strtolower($login) : $login]
        );

        if ($user === null) {
            $this->fakeVerify($password);

            return false;
        }

        if (!$this->isActive($user)) {
            return false;
        }

        if ($user['locked_until'] !== null && strtotime((string) $user['locked_until'] . ' UTC') > time()) {
            return false;
        }

        if (!password_verify($password, (string) $user['password_hash'])) {
            $this->registerFailedAttempt((int) $user['id']);

            return false;
        }

        if (password_needs_rehash((string) $user['password_hash'], (int) $this->config->get('security.password.algo'), (array) $this->config->get('security.password.options'))) {
            $this->db->execute(
                'UPDATE users SET password_hash = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?',
                [$this->hashPassword($password), (int) $user['id']]
            );
        }

        $this->clearFailedAttempts((int) $user['id']);

        if ((int) ($user['two_factor_enabled'] ?? 0) === 1) {
            $this->session->invalidate();
            $this->session->put('__2fa_pending', [
                'user_id' => (int) $user['id'],
                'remember' => $remember,
                'ip' => $ip,
                'created_at' => time(),
            ]);
            $this->session->regenerate();
            $user['__requires_2fa'] = true;

            return $user;
        }

        $this->establishSession($user, $remember, $ip);

        return $user;
    }

    /**
     * Returns the user awaiting two-factor verification, if any.
     *
     * @return array<string, mixed>|null
     */
    public function pendingTwoFactorUser(): ?array
    {
        $pending = $this->session->get('__2fa_pending');

        if (!is_array($pending) || time() - (int) ($pending['created_at'] ?? 0) > 600) {
            $this->session->forget('__2fa_pending');

            return null;
        }

        return $this->loadUser((int) ($pending['user_id'] ?? 0));
    }

    public function pendingTwoFactorMeta(): array
    {
        $pending = $this->session->get('__2fa_pending');

        return is_array($pending) ? $pending : [];
    }

    public function clearPendingTwoFactor(): void
    {
        $this->session->forget('__2fa_pending');
    }

    /**
     * Completes the two-factor login with a TOTP code or a recovery code.
     */
    public function completeTwoFactor(string $code, \App\Services\Totp $totp, Encrypter $encrypter): bool
    {
        $pending = $this->session->get('__2fa_pending');

        if (!is_array($pending) || time() - (int) ($pending['created_at'] ?? 0) > 600) {
            $this->session->forget('__2fa_pending');

            return false;
        }

        $user = $this->loadUser((int) ($pending['user_id'] ?? 0));

        if ($user === null || !$this->isActive($user) || empty($user['two_factor_secret'])) {
            $this->session->forget('__2fa_pending');

            return false;
        }

        $secret = '';
        $recovery = [];

        try {
            $secret = $encrypter->decrypt((string) $user['two_factor_secret']);

            if (!empty($user['two_factor_recovery_codes'])) {
                $decoded = $encrypter->decrypt((string) $user['two_factor_recovery_codes']);
                $recovery = is_array(json_decode($decoded, true)) ? json_decode($decoded, true) : [];
            }
        } catch (Throwable $exception) {
            $this->logger->error('Two factor secret could not be decrypted.', ['exception' => $exception]);

            return false;
        }

        $verified = $totp->verify($secret, $code);
        $usedRecoveryIndex = null;

        if (!$verified) {
            $normalized = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');

            if ($normalized !== '') {
                foreach ($recovery as $index => $hash) {
                    if (hash_equals((string) $hash, hash('sha256', $normalized))) {
                        $verified = true;
                        $usedRecoveryIndex = $index;
                        break;
                    }
                }
            }
        }

        if (!$verified) {
            return false;
        }

        if ($usedRecoveryIndex !== null) {
            unset($recovery[$usedRecoveryIndex]);
            $this->db->execute(
                'UPDATE users SET two_factor_recovery_codes = ? WHERE id = ?',
                [$encrypter->encrypt(json_encode(array_values($recovery))), (int) $user['id']]
            );
        }

        $this->session->forget('__2fa_pending');
        $this->establishSession($user, (bool) ($pending['remember'] ?? false), $pending['ip'] ?? null);

        return true;
    }

    public function isValidCredentials(array $user, string $password): bool
    {
        return password_verify($password, (string) $user['password_hash']);
    }

    public function loginById(int $userId, bool $remember = false, ?string $ip = null): bool
    {
        $user = $this->loadUser($userId);

        if ($user === null || !$this->isActive($user)) {
            return false;
        }

        $this->establishSession($user, $remember, $ip);

        return true;
    }

    public function loginUser(array $user, bool $remember = false, ?string $ip = null): void
    {
        $this->establishSession($user, $remember, $ip);
    }

    public function validateCredentials(array $user, string $password): bool
    {
        return password_verify($password, (string) $user['password_hash']);
    }

    public function logout(): void
    {
        $userId = $this->id();

        try {
            if ($userId !== null && $this->session->started()) {
                $this->db->execute(
                    'DELETE FROM user_sessions WHERE id = ?',
                    [hash('sha256', $this->session->id())]
                );
            }

            $this->clearRememberCookie();
        } catch (Throwable) {
        }

        $this->session->invalidate();
        $this->session->destroy();
        $this->user = null;
        $this->resolved = true;

        if ($userId !== null) {
            $this->events->dispatch('user.logged_out', ['user_id' => $userId]);
        }
    }

    public function hashPassword(string $password): string
    {
        $hash = password_hash(
            $password,
            (int) $this->config->get('security.password.algo', PASSWORD_DEFAULT),
            (array) $this->config->get('security.password.options', [])
        );

        if (!is_string($hash)) {
            throw new \RuntimeException('Password hashing failed.');
        }

        return $hash;
    }

    /** @return array<string, mixed>|null */
    private function loadUser(int $id): ?array
    {
        return $this->db->first(
            'SELECT u.*, r.slug AS role_slug, r.name AS role_name
             FROM users u
             LEFT JOIN roles r ON r.id = u.role_id
             WHERE u.id = ? AND u.deleted_at IS NULL
             LIMIT 1',
            [$id]
        );
    }

    private function isActive(array $user): bool
    {
        return in_array((string) $user['status'], ['active'], true)
            && (int) ($user['is_banned'] ?? 0) === 0;
    }

    private function establishSession(array $user, bool $remember, ?string $ip): void
    {
        $this->session->invalidate();
        $this->session->put('__auth_id', (int) $user['id']);
        $this->session->regenerate();
        $this->user = $user;
        $this->resolved = true;

        $this->db->execute(
            'INSERT INTO user_sessions (id, user_id, ip_address, user_agent, last_activity, created_at)
             VALUES (?, ?, ?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), ip_address = VALUES(ip_address),
                user_agent = VALUES(user_agent), last_activity = UTC_TIMESTAMP(), revoked_at = NULL',
            [
                hash('sha256', $this->session->id()),
                (int) $user['id'],
                $ip ?? (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
                substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500),
            ]
        );

        $this->db->execute(
            'UPDATE users SET last_login_at = UTC_TIMESTAMP(), last_ip = ?, failed_login_attempts = 0, locked_until = NULL WHERE id = ?',
            [$ip ?? (string) ($_SERVER['REMOTE_ADDR'] ?? ''), (int) $user['id']]
        );

        if ($remember) {
            $this->issueRememberToken((int) $user['id']);
        }

        $this->events->dispatch('user.logged_in', $user);
    }

    private function issueRememberToken(int $userId): void
    {
        $token = bin2hex(random_bytes(32));
        $expires = time() + 60 * 60 * 24 * 30;

        $this->db->execute(
            'DELETE FROM user_tokens WHERE user_id = ? AND type = ?',
            [$userId, 'remember']
        );

        $this->db->insert('user_tokens', [
            'user_id' => $userId,
            'type' => 'remember',
            'token_hash' => hash('sha256', $token),
            'expires_at' => gmdate('Y-m-d H:i:s', $expires),
            'created_at' => utc_now(),
        ]);

        $this->setRememberCookie($token, $expires);
    }

    private function attemptRememberLogin(): ?array
    {
        $token = $_COOKIE[self::REMEMBER_COOKIE] ?? null;

        if (!is_string($token) || preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            return null;
        }

        $row = $this->db->first(
            'SELECT ut.user_id, u.* FROM user_tokens ut
             JOIN users u ON u.id = ut.user_id
             WHERE ut.type = ? AND ut.token_hash = ? AND ut.used_at IS NULL
               AND (ut.expires_at IS NULL OR ut.expires_at > UTC_TIMESTAMP())
               AND u.deleted_at IS NULL
             LIMIT 1',
            ['remember', hash('sha256', $token)]
        );

        if ($row === null || !$this->isActive($row)) {
            $this->clearRememberCookie();

            return null;
        }

        $this->db->execute('UPDATE user_tokens SET used_at = UTC_TIMESTAMP() WHERE token_hash = ?', [hash('sha256', $token)]);
        $this->session->invalidate();
        $this->session->put('__auth_id', (int) $row['id']);
        $this->session->regenerate();
        $this->issueRememberToken((int) $row['id']);

        $this->db->execute(
            'INSERT INTO user_sessions (id, user_id, ip_address, user_agent, last_activity, created_at)
             VALUES (?, ?, ?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), last_activity = UTC_TIMESTAMP()',
            [
                hash('sha256', $this->session->id()),
                (int) $row['id'],
                (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
                substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500),
            ]
        );

        $this->events->dispatch('user.logged_in', $row);

        return $row;
    }

    private function setRememberCookie(string $token, int $expires): void
    {
        if (headers_sent()) {
            return;
        }

        $secure = $this->session->started()
            ? ((bool) $this->config->get('session.secure', false) || $this->isHttps())
            : $this->isHttps();

        setcookie(self::REMEMBER_COOKIE, $token, [
            'expires' => $expires,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function clearRememberCookie(): void
    {
        if (headers_sent()) {
            return;
        }

        if (isset($_COOKIE[self::REMEMBER_COOKIE])) {
            $this->db->execute(
                'UPDATE user_tokens SET used_at = UTC_TIMESTAMP() WHERE token_hash = ?',
                [hash('sha256', (string) $_COOKIE[self::REMEMBER_COOKIE])]
            );
        }

        setcookie(self::REMEMBER_COOKIE, '', [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => $this->isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    }

    private function isSessionRevoked(array $user): bool
    {
        $row = $this->db->first(
            'SELECT revoked_at FROM user_sessions WHERE id = ? AND user_id = ?',
            [hash('sha256', $this->session->id()), (int) $user['id']]
        );

        return $row !== null && $row['revoked_at'] !== null;
    }

    private function touchSession(): void
    {
        $this->db->execute(
            'UPDATE user_sessions SET last_activity = UTC_TIMESTAMP()
             WHERE id = ? AND (last_activity IS NULL OR last_activity < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 5 MINUTE))',
            [hash('sha256', $this->session->id())]
        );
    }

    private function touchActivity(array $user): void
    {
        $last = $user['last_seen_at'] ?? null;

        if ($last === null || strtotime((string) $last . ' UTC') < time() - 300) {
            $this->db->execute('UPDATE users SET last_seen_at = UTC_TIMESTAMP() WHERE id = ?', [(int) $user['id']]);
        }
    }

    private function registerFailedAttempt(int $userId): void
    {
        $this->db->execute(
            'UPDATE users SET failed_login_attempts = failed_login_attempts + 1,
                locked_until = IF(failed_login_attempts + 1 >= ?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL ? MINUTE), locked_until)
             WHERE id = ?',
            [
                (int) $this->config->get('security.max_login_attempts', 5),
                (int) $this->config->get('security.lockout_minutes', 15),
                $userId,
            ]
        );
    }

    private function clearFailedAttempts(int $userId): void
    {
        $this->db->execute(
            'UPDATE users SET failed_login_attempts = 0, locked_until = NULL WHERE id = ?',
            [$userId]
        );
    }

    private function fakeVerify(string $password): void
    {
        password_verify($password, '$2y$12$' . str_repeat('a', 53));
    }

    private function forgetSession(): void
    {
        $this->session->forget('__auth_id');
        $this->session->regenerate();
    }

    public function setUser(?array $user): void
    {
        $this->user = $user;
        $this->resolved = true;
    }
}
