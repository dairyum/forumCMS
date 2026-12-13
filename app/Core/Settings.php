<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

/**
 * Database-backed settings with cache and safe fallbacks when the CMS has
 * not been installed yet.
 */
class Settings
{
    /** @var array<string, mixed>|null */
    private ?array $items = null;

    public function __construct(
        private readonly Database $db,
        private readonly Cache $cache,
        private readonly Config $config
    ) {
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        if ($this->items !== null) {
            return $this->items;
        }

        try {
            $cached = $this->cache->get('settings.all', null);

            if (is_array($cached)) {
                return $this->items = $cached;
            }

            $rows = $this->db->select('SELECT setting_key, value, type FROM settings');
            $items = [];

            foreach ($rows as $row) {
                $items[(string) $row['setting_key']] = $this->cast(
                    (string) ($row['value'] ?? ''),
                    (string) ($row['type'] ?? 'string')
                );
            }

            $this->cache->put('settings.all', $items, 300);

            return $this->items = $items;
        } catch (Throwable) {
            return $this->items = $this->defaults();
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $items = $this->all();

        if (array_key_exists($key, $items)) {
            return $items[$key];
        }

        $defaults = $this->defaults();

        return $defaults[$key] ?? $default;
    }

    public function bool(string $key, bool $default = false): bool
    {
        $value = $this->get($key, $default);

        return filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? $default;
    }

    public function int(string $key, int $default = 0): int
    {
        $value = $this->get($key, $default);

        return is_numeric($value) ? (int) $value : $default;
    }

    public function set(string $key, mixed $value, string $type = 'string'): void
    {
        $stored = is_array($value) || is_bool($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value;

        $exists = $this->db->scalar('SELECT COUNT(*) FROM settings WHERE setting_key = ?', [$key]);

        if ((int) $exists > 0) {
            $this->db->execute(
                'UPDATE settings SET value = ?, type = ?, updated_at = UTC_TIMESTAMP() WHERE setting_key = ?',
                [$stored, $type, $key]
            );
        } else {
            $this->db->insert('settings', [
                'setting_key' => $key,
                'value' => $stored,
                'type' => $type,
                'group_name' => 'general',
                'updated_at' => utc_now(),
            ]);
        }

        $this->cache->forget('settings.all');
        $this->items = null;
    }

    public function flush(): void
    {
        $this->cache->forget('settings.all');
        $this->items = null;
    }

    private function cast(string $value, string $type): mixed
    {
        return match ($type) {
            'bool', 'boolean' => filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? false,
            'int', 'integer' => (int) $value,
            'float' => (float) $value,
            'json', 'array' => $this->decodeJson($value),
            default => $value,
        };
    }

    private function decodeJson(string $value): mixed
    {
        $decoded = json_decode($value, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
    }

    /** @return array<string, mixed> */
    private function defaults(): array
    {
        return [
            'site.name' => (string) $this->config->get('app.name', 'NexusForum'),
            'site.tagline' => '',
            'site.description' => '',
            'site.logo' => '',
            'site.favicon' => '',
            'site.timezone' => (string) $this->config->get('app.timezone', 'UTC'),
            'site.locale' => (string) $this->config->get('app.locale', 'es'),
            'site.theme' => 'modern-light',
            'site.color_mode' => 'auto',
            'site.registration_enabled' => (bool) $this->config->get('security.registration_enabled', true),
            'site.email_verification' => (bool) $this->config->get('security.email_verification_required', true),
            'site.guest_role_id' => 9,
            'site.maintenance' => false,
            'site.maintenance_message' => '',
            'site.installed_at' => null,
            'seo.title_suffix' => '',
            'seo.meta_description' => '',
            'seo.robots' => 'index,follow',
            'seo.sitemap_enabled' => true,
            'mail.from_name' => (string) $this->config->get('mail.from_name', 'NexusForum'),
            'mail.from_address' => (string) $this->config->get('mail.from_address', ''),
            'features.reactions' => true,
            'features.polls' => true,
            'features.private_messages' => true,
            'features.search' => true,
            'features.gamification' => true,
            'features.resources' => true,
            'features.social_login' => false,
            'features.api' => true,
            'spam.captcha' => 'none',
            'spam.require_approval_first_post' => false,
            'spam.min_account_age_minutes' => 0,
            'uploads.max_size_mb' => 10,
            'notifications.default_email' => true,
            'theme.active' => 'modern-light',
        ];
    }
}
