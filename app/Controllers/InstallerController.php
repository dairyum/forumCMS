<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Translator;
use App\Exceptions\ValidationException;
use App\Services\InstallerService;
use DateTimeZone;
use Throwable;

class InstallerController extends Controller
{
    private const STEPS = [
        'language', 'requirements', 'database', 'site', 'admin', 'mail', 'demo',
    ];

    public function index(Request $request): Response
    {
        if ($this->isInstalled()) {
            return $this->redirect(route('install.locked'));
        }

        $this->applyLanguage();

        return $this->view('installer.index', [
            'title' => __('installer.title'),
            'step' => 0,
            'currentStep' => 'language',
            'locale' => $this->session()->get('installer.language', config('app.locale', 'es')),
        ]);
    }

    public function language(Request $request): Response
    {
        if ($this->isInstalled()) {
            return $this->redirect(route('install.locked'));
        }

        if (!$this->verifyCsrf($request)) {
            return $this->expired();
        }

        $locale = (string) $request->input('locale', 'es');

        if (!in_array($locale, ['es', 'en'], true)) {
            $locale = 'es';
        }

        $this->session()->put('installer.language', $locale);
        $this->container->make(Translator::class)->setLocale($locale);

        return $this->redirect(route('install.requirements'));
    }

    public function requirements(Request $request): Response
    {
        if ($this->isInstalled()) {
            return $this->redirect(route('install.locked'));
        }

        if (!$this->session()->has('installer.language')) {
            return $this->redirect(route('install.index'));
        }

        $this->applyLanguage();
        $installer = new InstallerService(base_path());
        $checks = $installer->requirements();

        return $this->view('installer.requirements', [
            'title' => __('installer.requirements_title'),
            'step' => 1,
            'currentStep' => 'requirements',
            'checks' => $checks,
            'passed' => $installer->requirementsPassed(),
        ]);
    }

    public function requirementsPost(Request $request): Response
    {
        if ($this->isInstalled()) {
            return $this->redirect(route('install.locked'));
        }

        if (!$this->verifyCsrf($request)) {
            return $this->expired();
        }

        if (!$this->session()->has('installer.language')) {
            return $this->redirect(route('install.index'));
        }

        $installer = new InstallerService(base_path());

        if (!$installer->requirementsPassed()) {
            $this->session()->flash('error', __('installer.requirements_failed'));

            return $this->redirect(route('install.requirements'));
        }

        $this->session()->put('installer.requirements', true);

        return $this->redirect(route('install.database'));
    }

    public function database(Request $request): Response
    {
        if ($this->isInstalled()) {
            return $this->redirect(route('install.locked'));
        }

        if (!$this->session()->get('installer.requirements')) {
            return $this->redirect(route('install.requirements'));
        }

        $this->applyLanguage();

        return $this->view('installer.database', [
            'title' => __('installer.database_title'),
            'step' => 2,
            'currentStep' => 'database',
            'values' => $this->session()->get('installer.db_old', [
                'host' => '127.0.0.1',
                'port' => 3306,
                'database' => 'nexusforum',
                'username' => 'root',
            ]),
        ]);
    }

    public function databasePost(Request $request): Response
    {
        if ($this->isInstalled()) {
            return $this->redirect(route('install.locked'));
        }

        if (!$this->verifyCsrf($request)) {
            return $this->expired();
        }

        $db = [
            'host' => trim((string) $request->input('host', '127.0.0.1')),
            'port' => (int) $request->input('port', 3306),
            'database' => trim((string) $request->input('database', 'nexusforum')),
            'username' => trim((string) $request->input('username', '')),
            'password' => (string) $request->input('password', ''),
        ];

        try {
            (new InstallerService(base_path()))->testConnection($db, true);
        } catch (Throwable $exception) {
            $this->session()->put('installer.db_old', array_diff_key($db, ['password' => true]));
            $this->session()->flash('error', $exception->getMessage());

            return $this->redirect(route('install.database'));
        }

        $this->session()->put('installer.db', $db);
        $this->session()->put('installer.db_old', array_diff_key($db, ['password' => true]));
        $this->session()->flash('success', __('installer.connection_ok'));

        return $this->redirect(route('install.site'));
    }

    public function site(Request $request): Response
    {
        if ($this->isInstalled()) {
            return $this->redirect(route('install.locked'));
        }

        if (!$this->session()->has('installer.db')) {
            return $this->redirect(route('install.database'));
        }

        $this->applyLanguage();
        $defaults = [
            'name' => 'NexusForum',
            'url' => $this->detectUrl($request),
            'tagline' => '',
            'locale' => $this->session()->get('installer.language', 'es'),
            'timezone' => 'UTC',
            'registration_enabled' => 1,
            'email_verification' => 1,
        ];

        return $this->view('installer.site', [
            'title' => __('installer.site_title'),
            'step' => 3,
            'currentStep' => 'site',
            'values' => array_merge($defaults, $this->session()->get('installer.site_old', [])),
            'timezones' => $this->timezones(),
        ]);
    }

    public function sitePost(Request $request): Response
    {
        if ($this->isInstalled()) {
            return $this->redirect(route('install.locked'));
        }

        if (!$this->verifyCsrf($request)) {
            return $this->expired();
        }

        $site = [
            'name' => trim((string) $request->input('name', '')),
            'url' => rtrim(trim((string) $request->input('url', '')), '/'),
            'tagline' => trim((string) $request->input('tagline', '')),
            'locale' => (string) $request->input('locale', 'es'),
            'timezone' => (string) $request->input('timezone', 'UTC'),
            'registration_enabled' => $request->boolean('registration_enabled'),
            'email_verification' => $request->boolean('email_verification'),
        ];

        $errors = [];

        if ($site['name'] === '' || mb_strlen($site['name']) > 120) {
            $errors['name'] = __('installer.field_required');
        }

        if (filter_var($site['url'], FILTER_VALIDATE_URL) === false) {
            $errors['url'] = __('installer.invalid_url');
        }

        try {
            new DateTimeZone($site['timezone']);
        } catch (Throwable) {
            $errors['timezone'] = __('installer.invalid_timezone');
        }

        if (!in_array($site['locale'], ['es', 'en'], true)) {
            $errors['locale'] = __('installer.field_required');
        }

        if ($errors !== []) {
            $this->container->make(Session::class)->put('__errors', array_map(static fn (string $message): array => [$message], $errors));
            $this->session()->put('installer.site_old', $site);

            return $this->redirect(route('install.site'));
        }

        $this->session()->put('installer.site', $site);
        $this->session()->put('installer.site_old', $site);

        return $this->redirect(route('install.admin'));
    }

    public function admin(Request $request): Response
    {
        if ($this->isInstalled()) {
            return $this->redirect(route('install.locked'));
        }

        if (!$this->session()->has('installer.site')) {
            return $this->redirect(route('install.site'));
        }

        $this->applyLanguage();

        return $this->view('installer.admin', [
            'title' => __('installer.admin_title'),
            'step' => 4,
            'currentStep' => 'admin',
            'values' => $this->session()->get('installer.admin_old', ['username' => '', 'email' => '']),
        ]);
    }

    public function adminPost(Request $request): Response
    {
        if ($this->isInstalled()) {
            return $this->redirect(route('install.locked'));
        }

        if (!$this->verifyCsrf($request)) {
            return $this->expired();
        }

        $admin = [
            'username' => trim((string) $request->input('username', '')),
            'email' => strtolower(trim((string) $request->input('email', ''))),
            'password' => (string) $request->input('password', ''),
        ];

        $errors = [];

        if (preg_match('/^[a-zA-Z0-9_.-]{3,30}$/', $admin['username']) !== 1) {
            $errors['username'] = __('installer.admin_username_invalid');
        }

        if (filter_var($admin['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = __('installer.invalid_email');
        }

        if (mb_strlen($admin['password']) < 10
            || !preg_match('/[a-z]/', $admin['password'])
            || !preg_match('/[A-Z]/', $admin['password'])
            || !preg_match('/[0-9]/', $admin['password'])) {
            $errors['password'] = __('installer.password_policy');
        }

        if ($admin['password'] !== (string) $request->input('password_confirmation', '')) {
            $errors['password_confirmation'] = __('installer.password_mismatch');
        }

        if ($errors !== []) {
            $this->container->make(Session::class)->put('__errors', array_map(static fn (string $message): array => [$message], $errors));
            $this->session()->put('installer.admin_old', array_diff_key($admin, ['password' => true]));

            return $this->redirect(route('install.admin'));
        }

        $this->session()->put('installer.admin_old', array_diff_key($admin, ['password' => true]));
        $this->session()->put('installer.admin', $admin);

        return $this->redirect(route('install.mail'));
    }

    public function mail(Request $request): Response
    {
        if ($this->isInstalled()) {
            return $this->redirect(route('install.locked'));
        }

        if (!$this->session()->has('installer.admin')) {
            return $this->redirect(route('install.admin'));
        }

        $this->applyLanguage();

        return $this->view('installer.mail', [
            'title' => __('installer.mail_title'),
            'step' => 5,
            'currentStep' => 'mail',
            'values' => $this->session()->get('installer.smtp_old', [
                'host' => '',
                'port' => 587,
                'username' => '',
                'encryption' => 'tls',
                'from_address' => '',
            ]),
        ]);
    }

    public function mailPost(Request $request): Response
    {
        if ($this->isInstalled()) {
            return $this->redirect(route('install.locked'));
        }

        if (!$this->verifyCsrf($request)) {
            return $this->expired();
        }

        $smtp = [
            'host' => trim((string) $request->input('host', '')),
            'port' => max(1, min(65535, (int) $request->input('port', 587))),
            'username' => trim((string) $request->input('username', '')),
            'password' => (string) $request->input('password', ''),
            'encryption' => in_array($request->input('encryption'), ['tls', 'ssl', 'none'], true) ? (string) $request->input('encryption') : 'tls',
            'from_address' => trim((string) $request->input('from_address', '')),
        ];

        if ($smtp['from_address'] !== '' && filter_var($smtp['from_address'], FILTER_VALIDATE_EMAIL) === false) {
            $this->session()->flash('error', __('installer.invalid_email'));

            return $this->redirect(route('install.mail'));
        }

        $this->session()->put('installer.smtp', $smtp);
        $this->session()->put('installer.smtp_old', array_diff_key($smtp, ['password' => true]));

        return $this->redirect(route('install.demo'));
    }

    public function demo(Request $request): Response
    {
        if ($this->isInstalled()) {
            return $this->redirect(route('install.locked'));
        }

        if (!$this->session()->has('installer.smtp') || !$this->session()->has('installer.admin')) {
            return $this->redirect(route('install.admin'));
        }

        $this->applyLanguage();

        return $this->view('installer.demo', [
            'title' => __('installer.demo_title'),
            'step' => 6,
            'currentStep' => 'demo',
            'site' => $this->session()->get('installer.site'),
            'admin' => $this->session()->get('installer.admin_old'),
        ]);
    }

    public function finish(Request $request): Response
    {
        if ($this->isInstalled()) {
            return $this->redirect(route('install.locked'));
        }

        if (!$this->verifyCsrf($request)) {
            return $this->expired();
        }

        $this->applyLanguage();

        $site = $this->session()->get('installer.site');
        $db = $this->session()->get('installer.db');
        $admin = $this->session()->get('installer.admin');
        $smtp = $this->session()->get('installer.smtp', []);

        if (!is_array($site) || !is_array($db) || !is_array($admin)) {
            $this->session()->flash('error', __('installer.session_expired'));

            return $this->redirect(route('install.index'));
        }

        try {
            $installer = new InstallerService(base_path());
            $result = $installer->install([
                'site' => $site,
                'database' => $db,
                'admin' => $admin,
                'smtp' => $smtp,
                'demo' => $request->boolean('demo'),
            ]);
        } catch (Throwable $exception) {
            $this->container->make(\App\Core\Logger::class)->error('Web installation failed: {message}', ['message' => $exception->getMessage()]);
            $this->session()->flash('error', __('installer.install_failed') . ' ' . $exception->getMessage());

            return $this->redirect(route('install.demo'));
        }

        $this->session()->forget('installer.language');
        $this->session()->forget('installer.requirements');
        $this->session()->forget('installer.db');
        $this->session()->forget('installer.site');
        $this->session()->forget('installer.admin');
        $this->session()->forget('installer.smtp');
        $this->session()->forget('installer.db_old');
        $this->session()->forget('installer.site_old');
        $this->session()->forget('installer.admin_old');
        $this->session()->forget('installer.smtp_old');

        $siteUrl = rtrim((string) $site['url'], '/');

        return $this->view('installer.finish', [
            'title' => __('installer.install_success'),
            'step' => 7,
            'currentStep' => 'finish',
            'siteUrl' => $siteUrl,
            'adminUrl' => $siteUrl . '/admin',
            'siteName' => (string) $site['name'],
        ]);
    }

    public function locked(Request $request): Response
    {
        $this->applyLanguage();

        return $this->view('installer.locked', [
            'title' => __('installer.locked_title'),
            'step' => 0,
            'currentStep' => 'locked',
        ]);
    }

    private function isInstalled(): bool
    {
        return is_file(base_path('storage/installed.lock'));
    }

    private function session(): Session
    {
        return $this->container->make(Session::class);
    }

    private function verifyCsrf(Request $request): bool
    {
        $token = $request->input('_token');

        return is_string($token) && $this->session()->validateCsrf($token);
    }

    private function expired(): Response
    {
        $this->session()->flash('error', __('installer.session_expired'));

        return $this->redirect(route('install.index'));
    }

    private function applyLanguage(): void
    {
        $locale = (string) $this->session()->get('installer.language', config('app.locale', 'es'));

        if (in_array($locale, ['es', 'en'], true)) {
            $this->container->make(Translator::class)->setLocale($locale);
        }
    }

    private function detectUrl(Request $request): string
    {
        $scheme = $request->scheme();
        $host = $request->host();
        $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
        $base = rtrim(str_replace('\\', '/', dirname($script)), '/');

        if ($base === '.' || $base === '/') {
            $base = '';
        }

        return $scheme . '://' . $host . $base;
    }

    /** @return array<string, string> */
    private function timezones(): array
    {
        return [
            'UTC' => 'UTC',
            'America/Bogota' => 'America/Bogota',
            'America/Mexico_City' => 'America/Mexico_City',
            'America/Argentina/Buenos_Aires' => 'America/Argentina/Buenos_Aires',
            'America/New_York' => 'America/New_York',
            'America/Los_Angeles' => 'America/Los_Angeles',
            'Europe/Madrid' => 'Europe/Madrid',
            'Europe/London' => 'Europe/London',
            'Europe/Berlin' => 'Europe/Berlin',
            'Asia/Tokyo' => 'Asia/Tokyo',
        ];
    }
}
