<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Env;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Settings;
use App\Core\Translator;
use App\Exceptions\ValidationException;
use App\Services\Mailer;

class SettingsController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('admin.settings');
        $settings = $this->container->make(Settings::class);

        return $this->view('admin.settings', [
            'title' => __('admin.settings'),
            'settings' => $settings->all(),
            'env' => Env::all(),
            'activePage' => 'admin.settings',
        ]);
    }

    public function update(Request $request): Response
    {
        $this->authorize('admin.settings');
        $settings = $this->container->make(Settings::class);
        $db = $this->container->make(Database::class);

        if ($request->input('section') === 'mail') {
            $this->updateMail($request);
            $this->audit('settings.mail');
            $this->container->make(Session::class)->flash('success', __('admin.saved'));

            return $this->redirect(route('admin.settings') . '#mail');
        }

        $locale = (string) $request->input('site_locale', 'es');

        if (!in_array($locale, ['es', 'en'], true)) {
            $locale = 'es';
        }

        $timezone = (string) $request->input('site_timezone', 'UTC');

        try {
            new \DateTimeZone($timezone);
        } catch (\Throwable) {
            throw new ValidationException(['site_timezone' => ['Invalid timezone.']]);
        }

        $values = [
            'site.name' => [(string) $request->input('site_name', 'NexusForum'), 'string'],
            'site.tagline' => [(string) $request->input('site_tagline', ''), 'string'],
            'site.description' => [(string) $request->input('site_description', ''), 'string'],
            'site.locale' => [$locale, 'string'],
            'site.timezone' => [$timezone, 'string'],
            'site.registration_enabled' => [$request->boolean('registration_enabled'), 'bool'],
            'site.email_verification' => [$request->boolean('email_verification'), 'bool'],
            'site.approval_required' => [$request->boolean('approval_required'), 'bool'],
            'site.maintenance' => [$request->boolean('maintenance'), 'bool'],
            'site.maintenance_message' => [(string) $request->input('maintenance_message', ''), 'string'],
            'seo.title_suffix' => [(string) $request->input('seo_title_suffix', ''), 'string'],
            'seo.meta_description' => [(string) $request->input('seo_meta_description', ''), 'string'],
            'seo.robots' => [(string) $request->input('seo_robots', 'index,follow'), 'string'],
            'features.reactions' => [$request->boolean('features_reactions'), 'bool'],
            'features.polls' => [$request->boolean('features_polls'), 'bool'],
            'features.private_messages' => [$request->boolean('features_messages'), 'bool'],
            'features.search' => [$request->boolean('features_search'), 'bool'],
            'features.gamification' => [$request->boolean('features_gamification'), 'bool'],
            'features.resources' => [$request->boolean('features_resources'), 'bool'],
            'features.api' => [$request->boolean('features_api'), 'bool'],
            'uploads.max_size_mb' => [max(1, min(500, (int) $request->input('max_upload_size', 10))), 'int'],
            'avatar.max_size_kb' => [max(64, min(20000, (int) $request->input('avatar_max_size', 2048))), 'int'],
            'spam.require_approval_first_post' => [$request->boolean('approval_first_post'), 'bool'],
            'notifications.default_email' => [$request->boolean('default_email'), 'bool'],
        ];

        foreach ($values as $key => [$value, $type]) {
            $settings->set($key, $value, $type);
        }

        if ($request->boolean('make_default_language')) {
            $db->execute('UPDATE languages SET is_default = 0');
            $db->execute('UPDATE languages SET is_default = 1 WHERE code = ?', [$locale]);
        }

        $settings->flush();
        $this->audit('settings.update');
        $this->container->make(Session::class)->flash('success', __('admin.saved'));

        return $this->redirect(route('admin.settings'));
    }

    public function testMail(Request $request): Response
    {
        $this->authorize('admin.settings');
        $user = $this->requireUser();
        $sent = $this->container->make(Mailer::class)->test((string) $user['email']);
        $this->container->make(Session::class)->flash(
            $sent ? 'success' : 'error',
            $sent ? __('admin.test_email_sent') : __('admin.test_email_failed')
        );

        return $this->redirect(route('admin.settings') . '#mail');
    }

    private function updateMail(Request $request): void
    {
        $env = Env::all();
        $password = (string) $request->input('mail_password', '');

        $values = array_merge($env, [
            'MAIL_DRIVER' => (string) $request->input('mail_driver', 'smtp'),
            'MAIL_HOST' => (string) $request->input('mail_host', ''),
            'MAIL_PORT' => (string) max(1, min(65535, (int) $request->input('mail_port', 587))),
            'MAIL_USERNAME' => (string) $request->input('mail_username', ''),
            'MAIL_ENCRYPTION' => in_array($request->input('mail_encryption'), ['tls', 'ssl', 'none'], true) ? (string) $request->input('mail_encryption') : 'tls',
            'MAIL_FROM_ADDRESS' => (string) $request->input('mail_from_address', ''),
            'MAIL_FROM_NAME' => (string) $request->input('mail_from_name', 'NexusForum'),
        ]);

        if ($password !== '') {
            $values['MAIL_PASSWORD'] = $password;
        }

        if (!empty($values['MAIL_FROM_ADDRESS']) && filter_var($values['MAIL_FROM_ADDRESS'], FILTER_VALIDATE_EMAIL) === false) {
            throw new ValidationException(['mail_from_address' => [__('validation.email', ['attribute' => 'mail_from_address'])]]);
        }

        $values = array_map(static fn ($value): string => $value === null ? '' : (string) $value, $values);
        Env::write(base_path('.env'), $values);
    }

    private function audit(string $action): void
    {
        try {
            $this->container->make(Database::class)->insert('audit_logs', [
                'admin_id' => user_id(),
                'action' => $action,
                'object_type' => 'settings',
                'object_id' => null,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'created_at' => utc_now(),
            ]);
        } catch (\Throwable) {
        }
    }
}
