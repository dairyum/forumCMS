<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Container;
use App\Core\Events;
use App\Core\Gate;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Settings;
use App\Core\Str;
use App\Core\Translator;
use App\Core\Url;

if (!function_exists('app')) {
    function app(?string $abstract = null): mixed
    {
        $container = Container::getInstance();

        return $abstract === null ? $container : $container->make($abstract);
    }
}

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        try {
            return app(\App\Core\Config::class)->get($key, $default);
        } catch (\Throwable) {
            return $default;
        }
    }
}

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        return \App\Core\Env::get($key, $default);
    }
}

if (!function_exists('e')) {
    /**
     * Escape a value for safe HTML output.
     */
    function e(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_array($value) || is_object($value) && !method_exists($value, '__toString')) {
            return '';
        }

        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('__')) {
    function __(string $key, array $replacements = [], ?string $locale = null): string
    {
        try {
            return app(Translator::class)->get($key, $replacements, $locale);
        } catch (\Throwable) {
            return $key;
        }
    }
}

if (!function_exists('trans_choice')) {
    function trans_choice(string $key, int $count, array $replacements = []): string
    {
        return __($key, array_merge($replacements, ['count' => $count]));
    }
}

if (!function_exists('locale')) {
    function locale(): string
    {
        try {
            return app(Translator::class)->locale();
        } catch (\Throwable) {
            return 'es';
        }
    }
}

if (!function_exists('url')) {
    function url(string $path = '/', array $query = []): string
    {
        try {
            return app(Url::class)->to($path, $query);
        } catch (\Throwable) {
            return $path;
        }
    }
}

if (!function_exists('route')) {
    function route(string $name, array $parameters = [], bool $absolute = false): string
    {
        try {
            return app(Url::class)->route($name, $parameters, $absolute);
        } catch (\Throwable) {
            return '#';
        }
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        try {
            return app(Url::class)->asset($path);
        } catch (\Throwable) {
            return '/assets/' . ltrim($path, '/');
        }
    }
}

if (!function_exists('media_url')) {
    function media_url(string $path): string
    {
        try {
            return app(Url::class)->media($path);
        } catch (\Throwable) {
            return '/media/' . ltrim($path, '/');
        }
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        try {
            return app(Session::class)->csrfToken();
        } catch (\Throwable) {
            return '';
        }
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('method_field')) {
    function method_field(string $method): string
    {
        return '<input type="hidden" name="_method" value="' . e(strtoupper($method)) . '">';
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = null): mixed
    {
        try {
            $old = app(Session::class)->get('__old', []);

            return is_array($old) && array_key_exists($key, $old) ? $old[$key] : $default;
        } catch (\Throwable) {
            return $default;
        }
    }
}

if (!function_exists('session')) {
    function session(?string $key = null, mixed $default = null): mixed
    {
        $session = app(Session::class);

        return $key === null ? $session : $session->get($key, $default);
    }
}

if (!function_exists('auth_user')) {
    function auth_user(): ?array
    {
        try {
            return app(\App\Core\Auth::class)->user();
        } catch (\Throwable) {
            return null;
        }
    }
}

if (!function_exists('auth_check')) {
    function auth_check(): bool
    {
        return auth_user() !== null;
    }
}

if (!function_exists('user_id')) {
    function user_id(): ?int
    {
        $user = auth_user();

        return isset($user['id']) ? (int) $user['id'] : null;
    }
}

if (!function_exists('can')) {
    function can(string $permission, ?array $context = null): bool
    {
        try {
            return app(Gate::class)->allows($permission, $context);
        } catch (\Throwable) {
            return false;
        }
    }
}

if (!function_exists('is_admin')) {
    function is_admin(): bool
    {
        return can('admin.access');
    }
}

if (!function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        try {
            return app(Settings::class)->get($key, $default);
        } catch (\Throwable) {
            return $default;
        }
    }
}

if (!function_exists('abort')) {
    function abort(int $status, string $message = ''): never
    {
        throw new \App\Exceptions\HttpException($status, $message);
    }
}

if (!function_exists('redirect')) {
    function redirect(string $url, int $status = 302): Response
    {
        return Response::redirect($url, $status);
    }
}

if (!function_exists('back')) {
    function back(string $fallback = '/'): Response
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? null;

        if (is_string($referer) && $referer !== '') {
            $host = parse_url($referer, PHP_URL_HOST);
            $allowed = parse_url((string) config('app.url'), PHP_URL_HOST);

            if ($host === null || $host === $allowed) {
                return Response::redirect($referer);
            }
        }

        return Response::redirect($fallback);
    }
}

if (!function_exists('request')) {
    function request(): ?Request
    {
        try {
            return app(Application::class)->request();
        } catch (\Throwable) {
            return null;
        }
    }
}

if (!function_exists('now')) {
    function now(?string $timezone = null): \DateTimeImmutable
    {
        try {
            $tz = new \DateTimeZone($timezone ?? (string) config('app.timezone', 'UTC'));
        } catch (\Throwable) {
            $tz = new \DateTimeZone('UTC');
        }

        return new \DateTimeImmutable('now', $tz);
    }
}

if (!function_exists('utc_now')) {
    function utc_now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }
}

if (!function_exists('storage_path')) {
    function storage_path(string $path = ''): string
    {
        return base_path('storage' . ($path !== '' ? '/' . ltrim($path, '/') : ''));
    }
}

if (!function_exists('str_slug')) {
    function str_slug(string $value, string $fallback = 'item'): string
    {
        return Str::slug($value, $fallback);
    }
}

if (!function_exists('format_date')) {
    function format_date(int|string|\DateTimeInterface|null $value, string $format = 'medium', ?string $timezone = null): string
    {
        if ($value === null) {
            return '';
        }

        try {
            return app(Translator::class)->formatDate($value, $format, $timezone);
        } catch (\Throwable) {
            return is_string($value) ? $value : '';
        }
    }
}

if (!function_exists('format_number')) {
    function format_number(float|int $value): string
    {
        try {
            return app(Translator::class)->formatNumber($value);
        } catch (\Throwable) {
            return (string) $value;
        }
    }
}

if (!function_exists('time_ago')) {
    function time_ago(?string $datetime): string
    {
        if ($datetime === null || $datetime === '') {
            return '';
        }

        try {
            $date = new \DateTimeImmutable($datetime, new \DateTimeZone('UTC'));
            $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
            $diff = $now->getTimestamp() - $date->getTimestamp();

            if ($diff < 60) {
                return __('time.now');
            }

            if ($diff < 3600) {
                return __('time.minutes_ago', ['count' => (int) floor($diff / 60)]);
            }

            if ($diff < 86400) {
                return __('time.hours_ago', ['count' => (int) floor($diff / 3600)]);
            }

            if ($diff < 2592000) {
                return __('time.days_ago', ['count' => (int) floor($diff / 86400)]);
            }

            return format_date($datetime, 'short');
        } catch (\Throwable) {
            return (string) $datetime;
        }
    }
}

if (!function_exists('avatar_url')) {
    function avatar_url(?array $user, int $size = 96): string
    {
        $size = in_array($size, [32, 48, 64, 96, 128, 192], true) ? $size : 96;

        if (is_array($user) && !empty($user['avatar_path'])) {
            return media_url('avatars/' . basename((string) $user['avatar_path']));
        }

        $name = is_array($user) ? (string) ($user['display_name'] ?? $user['username'] ?? '?') : '?';
        $initials = Str::initials($name);
        $palette = ['#6366f1', '#0ea5e9', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899', '#14b8a6'];
        $color = $palette[abs(crc32($name)) % count($palette)];
        $fontSize = (int) round($size * 0.4);

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 ' . $size . ' ' . $size . '">'
            . '<rect width="' . $size . '" height="' . $size . '" rx="' . (int) ($size / 2) . '" fill="' . $color . '"/>'
            . '<text x="50%" y="50%" dy=".35em" text-anchor="middle" font-family="system-ui,-apple-system,Segoe UI,sans-serif" font-size="' . $fontSize . '" font-weight="600" fill="#ffffff">'
            . e($initials)
            . '</text></svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}

if (!function_exists('user_url')) {
    function user_url(?array $user): string
    {
        if (!is_array($user) || empty($user['username'])) {
            return url('/members');
        }

        return route('profile.show', ['username' => (string) $user['username']]);
    }
}

if (!function_exists('csrf_nonce')) {
    function csrf_nonce(): string
    {
        try {
            $request = app(Application::class)->request();

            return $request !== null ? (string) $request->attribute('csp_nonce', '') : '';
        } catch (\Throwable) {
            return '';
        }
    }
}

if (!function_exists('logger')) {
    function logger(): Logger
    {
        return app(Logger::class);
    }
}

require_once __DIR__ . '/icons.php';

if (!function_exists('canonical_url')) {
    function canonical_url(): string
    {
        $request = request();
        $path = $request !== null ? $request->path() : '/';

        return rtrim((string) config('app.url'), '/') . ($path === '/' ? '/' : $path);
    }
}

if (!function_exists('notification_unread_count')) {
    function notification_unread_count(): int
    {
        static $count = null;

        if ($count !== null) {
            return $count;
        }

        $userId = user_id();

        if ($userId === null) {
            return $count = 0;
        }

        try {
            return $count = app(\App\Services\NotificationService::class)->unreadCount($userId);
        } catch (\Throwable) {
            return $count = 0;
        }
    }
}

if (!function_exists('message_unread_count')) {
    function message_unread_count(): int
    {
        static $count = null;

        if ($count !== null) {
            return $count;
        }

        $userId = user_id();

        if ($userId === null) {
            return $count = 0;
        }

        try {
            return $count = (int) app(\App\Core\Database::class)->scalar(
                'SELECT COUNT(*) FROM conversation_messages m
                 JOIN conversation_members cm ON cm.conversation_id = m.conversation_id AND cm.user_id = ? AND cm.left_at IS NULL
                 WHERE m.user_id <> ? AND m.deleted_at IS NULL AND m.created_at > COALESCE(cm.last_read_at, ?)',
                [$userId, $userId, '1970-01-01 00:00:00']
            );
        } catch (\Throwable) {
            return $count = 0;
        }
    }
}

if (!function_exists('pending_reports_count')) {
    function pending_reports_count(): int
    {
        try {
            return (int) app(\App\Core\Database::class)->scalar(
                'SELECT COUNT(*) FROM reports WHERE status IN (?, ?)',
                ['open', 'in_review']
            );
        } catch (\Throwable) {
            return 0;
        }
    }
}

if (!function_exists('theme_default_mode')) {
    function theme_default_mode(): string
    {
        try {
            $theme = (string) setting('site.theme', 'modern-light');
            $manifest = base_path('themes/' . $theme . '/theme.json');

            if (is_file($manifest)) {
                $data = json_decode((string) file_get_contents($manifest), true);

                if (is_array($data) && in_array(($data['default_mode'] ?? ''), ['light', 'dark'], true)) {
                    return (string) $data['default_mode'];
                }
            }
        } catch (\Throwable) {
        }

        return 'light';
    }
}

if (!class_exists('Str', false)) {
    class_alias(\App\Core\Str::class, 'Str');
}

if (!function_exists('format_bytes')) {
    function format_bytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $power = $bytes > 0 ? floor(log($bytes, 1024)) : 0;
        $power = min((int) $power, count($units) - 1);
        $value = $bytes / (1024 ** $power);

        return round($value, $precision) . ' ' . $units[$power];
    }
}

if (!function_exists('is_rtl')) {
    function is_rtl(): bool
    {
        try {
            return app(\App\Core\Translator::class)->isRtl();
        } catch (\Throwable) {
            return false;
        }
    }
}

if (!function_exists('hook_filter')) {
    function hook_filter(string $name, mixed $value, array $context = []): mixed
    {
        try {
            return app(\App\Core\Events::class)->filter($name, $value, $context);
        } catch (\Throwable) {
            return $value;
        }
    }
}

if (!function_exists('hook_action')) {
    function hook_action(string $name, mixed $payload = null): mixed
    {
        try {
            return app(\App\Core\Events::class)->dispatch($name, $payload);
        } catch (\Throwable) {
            return $payload;
        }
    }
}

if (!function_exists('community_channels')) {
    /**
     * @return array<int, array<string, mixed>>
     */
    function community_channels(): array
    {
        static $channels = null;

        if ($channels !== null) {
            return $channels;
        }

        try {
            if (!app(\App\Core\Application::class)->installed()) {
                return $channels = [];
            }

            return $channels = app(\App\Repositories\ForumRepository::class)->index();
        } catch (\Throwable) {
            return $channels = [];
        }
    }
}

if (!function_exists('community_members')) {
    /**
     * @return array<int, array<string, mixed>>
     */
    function community_members(): array
    {
        static $members = null;

        if ($members !== null) {
            return $members;
        }

        try {
            if (!app(\App\Core\Application::class)->installed()) {
                return $members = [];
            }

            $repository = app(\App\Repositories\UserRepository::class);
            $online = $repository->online(8);

            return $members = $online !== [] ? $online : $repository->recentActive(8);
        } catch (\Throwable) {
            return $members = [];
        }
    }
}

if (!function_exists('role_label')) {
    function role_label(?string $slug, ?string $fallback = null): string
    {
        if ($slug !== null && $slug !== '') {
            $translated = __('roles.' . $slug);

            if ($translated !== 'roles.' . $slug) {
                return $translated;
            }
        }

        return $fallback ?: __('community.member');
    }
}

if (!function_exists('active_languages')) {
    /** @return array<int, array<string, mixed>> */
    function active_languages(): array
    {
        static $languages = null;

        if ($languages !== null) {
            return $languages;
        }

        try {
            if (!app(\App\Core\Application::class)->installed()) {
                return $languages = [];
            }

            return $languages = app(\App\Core\Database::class)->select(
                'SELECT code, name, native_name FROM languages WHERE is_active = 1 ORDER BY is_default DESC, code ASC'
            );
        } catch (\Throwable) {
            return $languages = [];
        }
    }
}
