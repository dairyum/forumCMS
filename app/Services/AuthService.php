<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Encrypter;
use App\Core\Events;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Settings;
use App\Core\Str;
use App\Exceptions\ValidationException;
use Throwable;

class AuthService
{
    public function __construct(
        private readonly Database $db,
        private readonly Auth $auth,
        private readonly Settings $settings,
        private readonly Mailer $mailer,
        private readonly Events $events,
        private readonly Logger $logger,
        private readonly Encrypter $encrypter,
        private readonly Totp $totp
    ) {
    }

    /**
     * @param array<string, mixed> $data username, email, password, locale
     * @return array{user_id: int, status: string}
     */
    public function register(array $data, Request $request): array
    {
        if (!$this->settings->bool('site.registration_enabled', true)) {
            throw new ValidationException(['email' => [__('auth.registration_disabled')]]);
        }

        $username = trim((string) $data['username']);
        $email = strtolower(trim((string) $data['email']));
        $password = (string) $data['password'];

        if ($this->db->scalar('SELECT COUNT(*) FROM users WHERE username = ?', [$username]) > 0) {
            throw new ValidationException(['username' => [__('validation.unique', ['attribute' => 'username'])]]);
        }

        if ($this->db->scalar('SELECT COUNT(*) FROM users WHERE email = ?', [$email]) > 0) {
            throw new ValidationException(['email' => [__('validation.unique', ['attribute' => 'email'])]]);
        }

        $approvalRequired = $this->settings->bool('site.approval_required', false);
        $status = $approvalRequired ? 'pending' : 'active';
        $roleSlug = 'registered';
        $roleId = (int) $this->db->scalar('SELECT id FROM roles WHERE slug = ?', [$roleSlug]);

        $now = utc_now();

        $userId = $this->db->transaction(function () use ($username, $email, $password, $status, $roleId, $request, $data): int {
            $userId = $this->db->insert('users', [
                'username' => $username,
                'email' => $email,
                'password_hash' => $this->auth->hashPassword($password),
                'display_name' => $username,
                'role_id' => $roleId > 0 ? $roleId : null,
                'status' => $status,
                'registered_ip' => $request->ip(),
                'locale' => (string) ($data['locale'] ?? locale()),
                'created_at' => utc_now(),
            ]);

            $this->db->insert('user_profiles', ['user_id' => $userId, 'created_at' => utc_now()]);
            $this->db->insert('user_preferences', [
                'user_id' => $userId,
                'locale' => (string) ($data['locale'] ?? locale()),
                'theme' => null,
                'show_online' => 1,
                'updated_at' => utc_now(),
            ]);

            return $userId;
        });

        $user = $this->db->first('SELECT * FROM users WHERE id = ?', [$userId]);

        if ($user !== null) {
            $this->events->dispatch('user.registered', $user);
            $this->sendVerificationEmail($user);
        }

        return ['user_id' => $userId, 'status' => $status];
    }

    public function sendVerificationEmail(array $user): void
    {
        if (!empty($user['email_verified_at'])) {
            return;
        }

        $token = Str::random(32);
        $expires = gmdate('Y-m-d H:i:s', time() + 86400);

        $this->db->execute(
            'DELETE FROM user_tokens WHERE user_id = ? AND type = ?',
            [(int) $user['id'], 'email_verify']
        );
        $this->db->insert('user_tokens', [
            'user_id' => (int) $user['id'],
            'type' => 'email_verify',
            'token_hash' => hash('sha256', $token),
            'expires_at' => $expires,
            'created_at' => utc_now(),
        ]);

        $url = route('verify.email', ['token' => $token], true);

        $this->mailer->sendTemplate((string) $user['email'], 'verify-email', [
            'subject' => __('mail.verify.subject', ['site' => (string) $this->settings->get('site.name', config('app.name'))]),
            'siteName' => (string) $this->settings->get('site.name', config('app.name')),
            'username' => (string) ($user['display_name'] ?: $user['username']),
            'url' => $url,
        ]);
    }

    public function verifyEmail(string $token): ?array
    {
        if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            return null;
        }

        $row = $this->db->first(
            'SELECT ut.*, u.status, u.email FROM user_tokens ut JOIN users u ON u.id = ut.user_id
             WHERE ut.type IN (?, ?) AND ut.token_hash = ? AND ut.used_at IS NULL
               AND (ut.expires_at IS NULL OR ut.expires_at > UTC_TIMESTAMP())
             LIMIT 1',
            ['email_verify', 'email_change', hash('sha256', $token)]
        );

        if ($row === null) {
            return null;
        }

        $meta = json_decode((string) ($row['meta'] ?? ''), true);
        $newEmail = is_array($meta) && isset($meta['email']) ? strtolower((string) $meta['email']) : null;

        $this->db->transaction(function () use ($row, $newEmail): void {
            $this->db->execute(
                'UPDATE users SET email_verified_at = UTC_TIMESTAMP() WHERE id = ?',
                [(int) $row['user_id']]
            );

            if ($newEmail !== null && filter_var($newEmail, FILTER_VALIDATE_EMAIL) !== false) {
                $this->db->execute('UPDATE users SET email = ? WHERE id = ?', [$newEmail, (int) $row['user_id']]);
            }

            if ($row['status'] === 'inactive') {
                $this->db->execute('UPDATE users SET status = ? WHERE id = ?', ['active', (int) $row['user_id']]);
            }

            if ($row['status'] === 'pending' && !$this->settings->bool('site.approval_required', false)) {
                $this->db->execute('UPDATE users SET status = ? WHERE id = ?', ['active', (int) $row['user_id']]);
            }

            $this->db->execute('UPDATE user_tokens SET used_at = UTC_TIMESTAMP() WHERE id = ?', [(int) $row['id']]);
        });

        return $this->db->first('SELECT * FROM users WHERE id = ?', [(int) $row['user_id']]);
    }

    public function sendPasswordReset(string $email): void
    {
        $user = $this->db->first('SELECT * FROM users WHERE email = ? AND deleted_at IS NULL', [strtolower(trim($email))]);

        if ($user === null || !in_array((string) $user['status'], ['active', 'inactive'], true)) {
            return;
        }

        $token = Str::random(32);

        $this->db->execute('DELETE FROM user_tokens WHERE user_id = ? AND type = ?', [(int) $user['id'], 'password_reset']);
        $this->db->insert('user_tokens', [
            'user_id' => (int) $user['id'],
            'type' => 'password_reset',
            'token_hash' => hash('sha256', $token),
            'expires_at' => gmdate('Y-m-d H:i:s', time() + 3600),
            'created_at' => utc_now(),
        ]);

        $this->mailer->sendTemplate((string) $user['email'], 'reset-password', [
            'subject' => __('mail.reset.subject', ['site' => (string) $this->settings->get('site.name', config('app.name'))]),
            'siteName' => (string) $this->settings->get('site.name', config('app.name')),
            'username' => (string) ($user['display_name'] ?: $user['username']),
            'url' => route('password.reset', ['token' => $token], true),
        ]);
    }

    public function validateResetToken(string $token): ?array
    {
        if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            return null;
        }

        return $this->db->first(
            'SELECT ut.*, u.username, u.email FROM user_tokens ut JOIN users u ON u.id = ut.user_id
             WHERE ut.type = ? AND ut.token_hash = ? AND ut.used_at IS NULL
               AND (ut.expires_at IS NULL OR ut.expires_at > UTC_TIMESTAMP())
             LIMIT 1',
            ['password_reset', hash('sha256', $token)]
        );
    }

    public function resetPassword(string $token, string $password): bool
    {
        $row = $this->validateResetToken($token);

        if ($row === null) {
            return false;
        }

        $this->db->transaction(function () use ($row, $password): void {
            $this->db->execute(
                'UPDATE users SET password_hash = ?, failed_login_attempts = 0, locked_until = NULL, updated_at = UTC_TIMESTAMP() WHERE id = ?',
                [$this->auth->hashPassword($password), (int) $row['user_id']]
            );

            $this->db->execute('UPDATE user_tokens SET used_at = UTC_TIMESTAMP() WHERE id = ?', [(int) $row['id']]);
            $this->db->execute(
                'UPDATE user_sessions SET revoked_at = UTC_TIMESTAMP() WHERE user_id = ? AND revoked_at IS NULL',
                [(int) $row['user_id']]
            );
        });

        $this->events->dispatch('user.password_reset', ['user_id' => (int) $row['user_id']]);

        return true;
    }

    public function changePassword(array $user, string $current, string $new): bool
    {
        if (!$this->auth->validateCredentials($user, $current)) {
            return false;
        }

        $this->db->execute(
            'UPDATE users SET password_hash = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?',
            [$this->auth->hashPassword($new), (int) $user['id']]
        );

        $this->db->execute(
            'UPDATE user_sessions SET revoked_at = UTC_TIMESTAMP() WHERE user_id = ? AND id <> ?',
            [(int) $user['id'], hash('sha256', session()->id())]
        );

        $this->events->dispatch('user.password_changed', ['user_id' => (int) $user['id']]);

        return true;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateProfile(array $user, array $data): void
    {
        $displayName = trim((string) ($data['display_name'] ?? ''));
        $bio = trim((string) ($data['bio'] ?? ''));
        $location = trim((string) ($data['location'] ?? ''));
        $website = trim((string) ($data['website'] ?? ''));
        $signature = trim((string) ($data['signature'] ?? ''));

        if ($website !== '' && filter_var($website, FILTER_VALIDATE_URL) === false) {
            throw new ValidationException(['website' => [__('validation.url', ['attribute' => 'website'])]]);
        }

        $this->db->execute(
            'UPDATE users SET display_name = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?',
            [$displayName !== '' ? mb_substr($displayName, 0, 80) : $user['username'], (int) $user['id']]
        );

        $exists = $this->db->scalar('SELECT COUNT(*) FROM user_profiles WHERE user_id = ?', [(int) $user['id']]);

        $profileData = [
            'bio' => mb_substr($bio, 0, 2000),
            'location' => mb_substr($location, 0, 100),
            'website' => mb_substr($website, 0, 255),
            'signature' => mb_substr($signature, 0, 1000),
            'updated_at' => utc_now(),
        ];

        if ((int) $exists > 0) {
            $sets = implode(', ', array_map(static fn (string $column): string => $column . ' = :' . $column, array_keys($profileData)));
            $this->db->execute(
                'UPDATE user_profiles SET ' . $sets . ' WHERE user_id = :user_id',
                array_merge($profileData, ['user_id' => (int) $user['id']])
            );
        } else {
            $this->db->insert('user_profiles', array_merge($profileData, ['user_id' => (int) $user['id']]));
        }

        $this->events->dispatch('user.profile_updated', ['user_id' => (int) $user['id']]);
    }

    public function updatePreferences(array $user, array $data): void
    {
        $theme = in_array(($data['theme'] ?? ''), ['', 'modern-light', 'modern-dark', 'classic-community'], true) ? (string) ($data['theme'] ?? '') : '';
        $locale = in_array(($data['locale'] ?? ''), ['es', 'en'], true) ? (string) $data['locale'] : null;
        $timezone = (string) ($data['timezone'] ?? 'UTC');

        try {
            new \DateTimeZone($timezone);
        } catch (Throwable) {
            $timezone = 'UTC';
        }

        $this->db->execute(
            'INSERT INTO user_preferences (user_id, theme, locale, timezone, show_online, notifications, privacy, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE theme = VALUES(theme), locale = VALUES(locale), timezone = VALUES(timezone),
                show_online = VALUES(show_online), notifications = VALUES(notifications), privacy = VALUES(privacy), updated_at = VALUES(updated_at)',
            [
                (int) $user['id'],
                $theme !== '' ? $theme : null,
                $locale,
                $timezone,
                !empty($data['show_online']) ? 1 : 0,
                json_encode([
                    'email' => !empty($data['email_notifications']),
                    'mentions' => !empty($data['mention_notifications']),
                ]),
                json_encode([
                    'activity' => !empty($data['public_activity']),
                ]),
                utc_now(),
            ]
        );

        if ($locale !== null) {
            $this->db->execute('UPDATE users SET locale = ? WHERE id = ?', [$locale, (int) $user['id']]);
        }

        $this->db->execute('UPDATE users SET timezone = ? WHERE id = ?', [$timezone, (int) $user['id']]);
    }

    public function requestEmailChange(array $user, string $newEmail, string $password): void
    {
        if (!$this->auth->validateCredentials($user, $password)) {
            throw new ValidationException(['password' => [__('auth.password_incorrect')]]);
        }

        $newEmail = strtolower(trim($newEmail));

        if (filter_var($newEmail, FILTER_VALIDATE_EMAIL) === false) {
            throw new ValidationException(['email' => [__('validation.email', ['attribute' => 'email'])]]);
        }

        if ($this->db->scalar('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [$newEmail, (int) $user['id']]) > 0) {
            throw new ValidationException(['email' => [__('validation.unique', ['attribute' => 'email'])]]);
        }

        $token = Str::random(32);

        $this->db->execute('DELETE FROM user_tokens WHERE user_id = ? AND type = ?', [(int) $user['id'], 'email_change']);
        $this->db->insert('user_tokens', [
            'user_id' => (int) $user['id'],
            'type' => 'email_change',
            'token_hash' => hash('sha256', $token),
            'expires_at' => gmdate('Y-m-d H:i:s', time() + 3600),
            'meta' => json_encode(['email' => $newEmail]),
            'created_at' => utc_now(),
        ]);

        $this->mailer->sendTemplate($newEmail, 'verify-email', [
            'subject' => __('mail.verify.subject', ['site' => (string) $this->settings->get('site.name', config('app.name'))]),
            'siteName' => (string) $this->settings->get('site.name', config('app.name')),
            'username' => (string) ($user['display_name'] ?: $user['username']),
            'url' => route('verify.email', ['token' => $token], true),
        ]);
    }

    public function updateUsername(array $user, string $username, string $password): void
    {
        if (!$this->auth->validateCredentials($user, $password)) {
            throw new ValidationException(['password' => [__('auth.password_incorrect')]]);
        }

        $username = trim($username);

        if (preg_match('/^[a-zA-Z0-9_.-]{3,30}$/', $username) !== 1) {
            throw new ValidationException(['username' => [__('validation.username')]]);
        }

        if ($this->db->scalar('SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?', [$username, (int) $user['id']]) > 0) {
            throw new ValidationException(['username' => [__('validation.unique', ['attribute' => 'username'])]]);
        }

        $this->db->execute('UPDATE users SET username = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?', [$username, (int) $user['id']]);
    }

    /**
     * Starts TOTP setup. The secret stays in the session until confirmed.
     *
     * @return array{secret: string, uri: string}
     */
    public function beginTwoFactorSetup(array $user): array
    {
        $secret = $this->totp->generateSecret();
        session()->put('__2fa_setup_secret', $secret);

        $issuer = (string) $this->settings->get('site.name', config('app.name'));

        return [
            'secret' => $secret,
            'uri' => $this->totp->provisioningUri($secret, (string) $user['email'], $issuer),
        ];
    }

    /** @return array<int, string> */
    public function confirmTwoFactorSetup(array $user, string $code): array
    {
        $secret = (string) session()->get('__2fa_setup_secret', '');

        if ($secret === '' || !$this->totp->verify($secret, $code)) {
            throw new ValidationException(['code' => [__('auth.invalid_two_factor')]]);
        }

        $recoveryCodes = $this->totp->generateRecoveryCodes();
        $hashed = array_map(static fn (string $plain): string => hash('sha256', strtoupper(str_replace([' ', '-'], '', $plain))), $recoveryCodes);

        $this->db->execute(
            'UPDATE users SET two_factor_enabled = 1, two_factor_secret = ?, two_factor_recovery_codes = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?',
            [
                $this->encrypter->encrypt($secret),
                $this->encrypter->encrypt(json_encode($hashed)),
                (int) $user['id'],
            ]
        );

        session()->forget('__2fa_setup_secret');
        $this->events->dispatch('user.two_factor_enabled', ['user_id' => (int) $user['id']]);

        return $recoveryCodes;
    }

    public function disableTwoFactor(array $user, string $password): void
    {
        if (!$this->auth->validateCredentials($user, $password)) {
            throw new ValidationException(['password' => [__('auth.password_incorrect')]]);
        }

        $this->db->execute(
            'UPDATE users SET two_factor_enabled = 0, two_factor_secret = NULL, two_factor_recovery_codes = NULL WHERE id = ?',
            [(int) $user['id']]
        );

        $this->events->dispatch('user.two_factor_disabled', ['user_id' => (int) $user['id']]);
    }

    /**
     * Exports the authenticated user's personal data as an array.
     */
    public function exportData(array $user): array
    {
        $userId = (int) $user['id'];

        return [
            'exported_at' => gmdate('c'),
            'account' => array_diff_key($user, ['password_hash' => true, 'two_factor_secret' => true, 'two_factor_recovery_codes' => true]),
            'profile' => $this->db->first('SELECT * FROM user_profiles WHERE user_id = ?', [$userId]),
            'preferences' => $this->db->first('SELECT * FROM user_preferences WHERE user_id = ?', [$userId]),
            'topics' => $this->db->select('SELECT id, title, slug, created_at FROM topics WHERE user_id = ? AND deleted_at IS NULL', [$userId]),
            'posts' => $this->db->select('SELECT id, topic_id, content, created_at FROM posts WHERE user_id = ? AND deleted_at IS NULL', [$userId]),
            'notifications' => $this->db->select('SELECT type, title, url, created_at FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 500', [$userId]),
            'sessions' => $this->db->select('SELECT ip_address, user_agent, last_activity, created_at FROM user_sessions WHERE user_id = ?', [$userId]),
        ];
    }

    public function anonymizeAccount(array $user, string $password): void
    {
        if (!$this->auth->validateCredentials($user, $password)) {
            throw new ValidationException(['password' => [__('auth.password_incorrect')]]);
        }

        $anon = 'deleted-' . $user['id'] . '-' . substr(hash('sha256', (string) $user['email']), 0, 8);

        $this->db->transaction(function () use ($user, $anon): void {
            $this->db->execute(
                'UPDATE users SET username = ?, display_name = ?, email = ?, password_hash = ?, status = ?, deleted_at = UTC_TIMESTAMP(),
                    avatar_path = NULL, cover_path = NULL, two_factor_enabled = 0, two_factor_secret = NULL, two_factor_recovery_codes = NULL,
                    last_ip = NULL, registered_ip = NULL
                 WHERE id = ?',
                [
                    $anon,
                    $anon,
                    $anon . '@invalid.local',
                    password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
                    'deleted',
                    (int) $user['id'],
                ]
            );

            $this->db->execute('DELETE FROM user_sessions WHERE user_id = ?', [(int) $user['id']]);
            $this->db->execute('DELETE FROM user_tokens WHERE user_id = ?', [(int) $user['id']]);
            $this->db->execute('UPDATE posts SET user_id = NULL WHERE user_id = ?', [(int) $user['id']]);
            $this->db->execute('UPDATE topics SET user_id = NULL WHERE user_id = ?', [(int) $user['id']]);
            $this->db->execute('UPDATE user_profiles SET bio = NULL, location = NULL, website = NULL, social = NULL, signature = NULL WHERE user_id = ?', [(int) $user['id']]);
        });
    }

    public function revokeSession(int $userId, string $sessionHash): bool
    {
        if (preg_match('/^[a-f0-9]{64}$/', $sessionHash) !== 1) {
            return false;
        }

        return $this->db->execute(
            'UPDATE user_sessions SET revoked_at = UTC_TIMESTAMP() WHERE id = ? AND user_id = ?',
            [$sessionHash, $userId]
        ) > 0;
    }

    public function revokeOtherSessions(int $userId, string $currentHash): void
    {
        $this->db->execute(
            'UPDATE user_sessions SET revoked_at = UTC_TIMESTAMP() WHERE user_id = ? AND id <> ? AND revoked_at IS NULL',
            [$userId, $currentHash]
        );
    }
}
