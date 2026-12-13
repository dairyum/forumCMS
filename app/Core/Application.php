<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\CsrfTokenMismatchException;
use App\Exceptions\HttpException;
use App\Exceptions\ValidationException;
use App\Middleware\EnsureNotInMaintenance;
use App\Middleware\SecurityHeaders;
use App\Middleware\VerifyCsrfToken;
use Throwable;

class Application
{
    public const VERSION = '1.0.0';

    private Container $container;
    private ?Request $request = null;
    private bool $booted = false;
    private bool $routesLoaded = false;

    /** @var array<int, string> */
    private array $globalMiddleware = [
        SecurityHeaders::class,
        VerifyCsrfToken::class,
        EnsureNotInMaintenance::class,
    ];

    public function __construct(private readonly string $basePath)
    {
        $this->container = new Container();
        $this->container->instance(self::class, $this);
        $this->container->alias('app', self::class);
    }

    public function container(): Container
    {
        return $this->container;
    }

    public function basePath(string $path = ''): string
    {
        return $path === '' ? $this->basePath : $this->basePath . DIRECTORY_SEPARATOR . ltrim($path, '/\\');
    }

    public function request(): ?Request
    {
        return $this->request;
    }

    public function boot(): void
    {
        if ($this->booted) {
            return;
        }

        Env::load($this->basePath('.env'));

        $config = new Config($this->basePath('config'));
        $this->container->instance(Config::class, $config);
        $this->container->instance('config', $config);

        $logger = new Logger(
            $this->basePath('storage/logs'),
            (string) $config->get('app.env') === 'production' ? 'warning' : 'debug',
            true
        );
        $this->container->instance(Logger::class, $logger);
        $this->container->instance(\Psr\Log\LoggerInterface::class, $logger);

        $this->container->singleton(Database::class, fn (Container $c): Database => new Database($c->make(Config::class)));
        $this->container->singleton(Session::class, fn (Container $c): Session => new Session($c->make(Config::class), $this->basePath('storage/sessions')));
        $this->container->singleton(Cache::class, fn (Container $c): Cache => new Cache($c->make(Config::class)));
        $this->container->singleton(Events::class, fn (): Events => new Events());
        $this->container->singleton(Translator::class, fn (Container $c): Translator => new Translator($c->make(Config::class), $this->basePath('resources/languages')));
        $this->container->singleton(Router::class, fn (Container $c): Router => new Router($c));
        $this->container->singleton(Url::class, fn (Container $c): Url => new Url($c->make(Config::class), $c->make(Router::class)));
        $this->container->singleton(View::class, fn (Container $c): View => new View(
            $c->make(Config::class),
            $this->basePath('resources/views'),
            $this->basePath('themes'),
            $this->basePath('storage/cache/views')
        ));
        $this->container->singleton(Settings::class, fn (Container $c): Settings => new Settings(
            $c->make(Database::class),
            $c->make(Cache::class),
            $c->make(Config::class)
        ));
        $this->container->singleton(Auth::class, fn (Container $c): Auth => new Auth(
            $c->make(Database::class),
            $c->make(Session::class),
            $c->make(Config::class),
            $c->make(Events::class),
            $c->make(Logger::class)
        ));
        $this->container->singleton(Gate::class, fn (Container $c): Gate => new Gate(
            $c->make(Database::class),
            $c->make(Auth::class),
            $c->make(Settings::class)
        ));
        $this->container->singleton(RateLimiter::class, fn (Container $c): RateLimiter => new RateLimiter($c->make(Database::class)));
        $this->container->singleton(Validator::class, fn (Container $c): Validator => new Validator(
            $c->make(Database::class),
            $c->make(Translator::class)
        ));
        $this->container->singleton(\App\Services\Sanitizer::class, fn (): \App\Services\Sanitizer => new \App\Services\Sanitizer());
        $this->container->singleton(\App\Services\FileStorage::class, fn (Container $c): \App\Services\FileStorage => new \App\Services\FileStorage($c->make(Config::class)));
        $this->container->singleton(\App\Services\Mailer::class, fn (Container $c): \App\Services\Mailer => new \App\Services\Mailer($c->make(Config::class), $c->make(Logger::class)));
        $this->container->singleton(\App\Services\Migrator::class, fn (Container $c): \App\Services\Migrator => new \App\Services\Migrator($c->make(Database::class), $this->basePath('database/migrations')));

        $this->registerErrorHandlers();
        $this->registerEventDefaults();

        $this->booted = true;
    }

    public function installed(): bool
    {
        if (is_file($this->basePath('storage/installer.disabled'))) {
            return false;
        }

        return Env::bool('APP_INSTALLED', false) && is_file($this->basePath('storage/installed.lock'));
    }

    public function version(): string
    {
        return self::VERSION;
    }

    public function run(): void
    {
        $this->boot();
        $this->request = Request::capture();

        $session = $this->container->make(Session::class);
        $session->start();

        $baseUrl = $this->detectBaseUrl();
        $this->container->make(Router::class)->setBasePath($baseUrl);
        $this->container->make(Url::class)->setBasePath($baseUrl);

        if ($this->installed()) {
            $this->prepareInstalledContext();
        } else {
            $this->shareFallbackViewData();
        }

        $this->loadRoutes();

        try {
            $pipeline = new Pipeline($this->container);
            $response = $pipeline
                ->send($this->request)
                ->through($this->globalMiddleware)
                ->then(fn (Request $request): Response => $this->container->make(Router::class)->dispatch($request));
        } catch (Throwable $exception) {
            $response = $this->handleException($exception, $this->request);
        }

        $response->send();
    }

    private function detectBaseUrl(): string
    {
        $scriptName = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
        $base = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');

        if ($base === '.' || $base === '/') {
            return '';
        }

        return $base;
    }

    private function prepareInstalledContext(): void
    {
        try {
            $auth = $this->container->make(Auth::class);
            $user = $auth->user();
            $translator = $this->container->make(Translator::class);
            $session = $this->container->make(Session::class);

            try {
                $activeLocales = array_column(
                    $this->container->make(Database::class)->select('SELECT code FROM languages WHERE is_active = 1 ORDER BY is_default DESC, code'),
                    'code'
                );

                if ($activeLocales !== []) {
                    $translator->setActiveLocales($activeLocales);
                }
            } catch (Throwable) {
            }

            if ($user !== null && !empty($user['locale']) && $translator->isSupported((string) $user['locale'])) {
                $translator->setLocale((string) $user['locale']);
            } else {
                $translator->setLocale($translator->detect($this->request, $session));
            }

            $settings = $this->container->make(Settings::class);
            $view = $this->container->make(View::class);
            $theme = (string) $settings->get('site.theme', 'modern-light');

            if ($user !== null) {
                try {
                    $preference = $this->container->make(Database::class)->scalar(
                        'SELECT theme FROM user_preferences WHERE user_id = ? AND theme IS NOT NULL AND theme <> \'\' LIMIT 1',
                        [(int) $user['id']]
                    );

                    if (is_string($preference) && in_array($preference, ['modern-light', 'modern-dark', 'classic-community'], true)) {
                        $theme = $preference;
                    }
                } catch (Throwable) {
                }
            }

            $view->setTheme($theme);

            $this->shareViewData($user, $settings);
            $view->share('themeName', $theme);
            $view->share('currentTheme', $theme);

            try {
                $this->container->make(\App\Services\PluginManager::class)->boot();
            } catch (Throwable $exception) {
                $this->container->make(Logger::class)->error('Plugin boot failed: {message}', [
                    'message' => $exception->getMessage(),
                    'exception' => $exception,
                ]);
            }

            $this->container->make(Events::class)->dispatch('app.booted', $this);
        } catch (Throwable $exception) {
            $this->container->make(Logger::class)->error('Application context failed: {message}', [
                'message' => $exception->getMessage(),
                'exception' => $exception,
            ]);

            if ($this->isDatabaseFailure($exception)) {
                $this->renderFatal(locale() === 'en' ? 'Database connection failed. Check your configuration.' : 'No se pudo conectar con la base de datos. Revisa la configuración.');
                exit;
            }
        }
    }

    private function shareViewData(?array $user, Settings $settings): void
    {        $view = $this->container->make(View::class);
        $translator = $this->container->make(Translator::class);
        $session = $this->container->make(Session::class);

        $view->share('siteName', $settings->get('site.name', config('app.name')));
        $view->share('siteTagline', $settings->get('site.tagline', ''));
        $view->share('siteDescription', $settings->get('site.description', ''));
        $view->share('siteLogo', $settings->get('site.logo', ''));
        $view->share('currentUser', $user);
        $view->share('locale', $translator->locale());
        $view->share('isRtl', $translator->isRtl());
        $view->share('flashSuccess', $session->getFlash('success'));
        $view->share('flashError', $session->getFlash('error'));
        $view->share('flashStatus', $session->getFlash('status'));
        $view->share('validationErrors', $session->get('__errors', []));
        $view->share('themeName', $settings->get('site.theme', 'modern-light'));
        $view->share('colorMode', $settings->get('site.color_mode', 'auto'));
        $view->share('appVersion', self::VERSION);

        if ($session->has('__errors')) {
            $session->forget('__errors');
        }
    }

    private function shareFallbackViewData(): void
    {
        $view = $this->container->make(View::class);
        $translator = $this->container->make(Translator::class);
        $session = $this->container->make(Session::class);
        $view->share('siteName', config('app.name', 'NexusForum'));
        $view->share('siteTagline', '');
        $view->share('siteDescription', '');
        $view->share('siteLogo', '');
        $view->share('currentUser', null);
        $view->share('locale', $translator->locale());
        $view->share('isRtl', $translator->isRtl());
        $view->share('flashSuccess', $session->getFlash('success'));
        $view->share('flashError', $session->getFlash('error'));
        $view->share('flashStatus', $session->getFlash('status'));
        $view->share('validationErrors', $session->pull('__errors') ?? []);
        $view->share('themeName', 'modern-light');
        $view->share('currentTheme', 'modern-light');
        $view->share('colorMode', 'auto');
        $view->share('appVersion', self::VERSION);
    }

    private function loadRoutes(): void
    {
        if ($this->routesLoaded) {
            return;
        }

        $router = $this->container->make(Router::class);
        $installed = $this->installed();

        if (!$installed) {
            require $this->basePath('routes/install.php');

            if (!str_starts_with($this->request?->path() ?? '/', '/install')) {
                $target = url('/install');
                $router->add(['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE'], '/{any?}', static function () use ($target): Response {
                    return Response::redirect($target);
                })->where('any', '.*');
            }

            $this->routesLoaded = true;

            return;
        }

        foreach (['web.php', 'auth.php', 'forum.php', 'community.php', 'admin.php', 'api.php'] as $file) {
            $path = $this->basePath('routes/' . $file);

            if (is_file($path)) {
                require $path;
            }
        }

        $this->routesLoaded = true;
    }

    public function handleException(Throwable $exception, ?Request $request): Response
    {
        $logger = $this->container->make(Logger::class);

        if ($exception instanceof ValidationException) {
            return $this->handleValidationException($exception, $request);
        }

        $status = $exception instanceof HttpException ? $exception->statusCode() : 500;

        if ($status >= 500) {
            $logger->error('{class}: {message}', [
                'class' => $exception::class,
                'message' => $exception->getMessage(),
                'exception' => $exception,
            ]);
        } elseif ($status === 403) {
            $logger->warning('Forbidden access: {message}', ['message' => $exception->getMessage()]);
        }

        $headers = $exception instanceof HttpException ? $exception->headers() : [];

        if ($request !== null && $request->wantsJson()) {
            $payload = ['error' => $this->safeErrorMessage($exception, $status)];

            if (config('app.debug', false) && $status >= 500) {
                $payload['debug'] = [
                    'exception' => $exception::class,
                    'message' => $exception->getMessage(),
                    'file' => $exception->getFile() . ':' . $exception->getLine(),
                ];
            }

            return Response::json($payload, $status, $headers);
        }

        return $this->renderErrorPage($status, $exception, $headers);
    }

    private function handleValidationException(ValidationException $exception, ?Request $request): Response
    {
        $session = $this->container->make(Session::class);
        $session->put('__errors', $exception->errors());

        $old = $request?->all() ?? [];
        unset($old['_token'], $old['password'], $old['password_confirmation'], $old['current_password']);
        $session->put('__old', $old);
        $session->flash('error', $exception->getMessage());

        if ($request !== null && $request->wantsJson()) {
            return Response::json([
                'error' => $exception->getMessage(),
                'errors' => $exception->errors(),
            ], 422);
        }

        return Response::redirect($this->safeBackUrl($request));
    }

    private function safeBackUrl(?Request $request): string
    {
        $referer = $request?->header('referer');

        if ($referer !== null) {
            $host = parse_url($referer, PHP_URL_HOST);
            $allowed = parse_url((string) config('app.url'), PHP_URL_HOST);

            if ($host === null || $host === $allowed) {
                return $referer;
            }
        }

        return url('/');
    }

    private function safeErrorMessage(Throwable $exception, int $status): string
    {
        if (config('app.debug', false)) {
            return $exception->getMessage();
        }

        return match ($status) {
            400 => __('errors.bad_request'),
            401 => __('errors.unauthorized'),
            403 => __('errors.forbidden'),
            404 => __('errors.not_found'),
            405 => __('errors.method_not_allowed'),
            419 => __('errors.page_expired'),
            422 => __('errors.unprocessable'),
            429 => __('errors.too_many_requests'),
            503 => __('errors.maintenance'),
            default => __('errors.server_error'),
        };
    }

    /** @param array<string, string> $headers */
    private function renderErrorPage(int $status, Throwable $exception, array $headers = []): Response
    {
        $debug = (bool) config('app.debug', false);
        $template = in_array($status, [403, 404, 405, 419, 429, 500, 503], true) ? 'errors.' . $status : 'errors.generic';
        $data = [
            'status' => $status,
            'message' => $this->safeErrorMessage($exception, $status),
            'exception' => $debug ? $exception : null,
        ];

        try {
            $view = $this->container->make(View::class);
            $html = $view->renderIfExists($template, $data) ?? $view->render('errors.generic', $data);
        } catch (Throwable) {
            $html = '<!doctype html><html><head><meta charset="utf-8"><title>' . $status . '</title></head><body><h1>' . $status . '</h1><p>' . e($this->safeErrorMessage($exception, $status)) . '</p></body></html>';
        }

        return new Response($html, $status, array_merge([
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
            'Cache-Control' => 'no-store, private',
        ], $headers));
    }

    private function renderFatal(string $message): void
    {
        if (headers_sent()) {
            echo $message;

            return;
        }

        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');

        echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Database error</title></head><body style="font-family:system-ui;background:#0f172a;color:#e2e8f0;display:grid;place-items:center;min-height:100vh;margin:0"><main style="max-width:40rem;padding:2rem"><h1>NexusForum</h1><p>' . e($message) . '</p></main></body></html>';
    }

    private function isDatabaseFailure(Throwable $exception): bool
    {
        return $exception instanceof \PDOException;
    }

    private function registerErrorHandlers(): void
    {
        $logger = $this->container->make(Logger::class);

        set_error_handler(static function (int $severity, string $message, string $file, int $line) use ($logger): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }

            if (in_array($severity, [E_DEPRECATED, E_USER_DEPRECATED], true)) {
                $logger->debug('PHP deprecation: {message} in {file}:{line}', [
                    'message' => $message,
                    'file' => $file,
                    'line' => $line,
                ]);

                return true;
            }

            throw new \ErrorException($message, 0, $severity, $file, $line);
        });

        register_shutdown_function(static function () use ($logger): void {
            $error = error_get_last();

            if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                $logger->critical('Fatal error: {message} in {file}:{line}', [
                    'message' => $error['message'],
                    'file' => $error['file'],
                    'line' => $error['line'],
                ]);
            }
        });
    }

    private function registerEventDefaults(): void
    {
        $events = $this->container->make(Events::class);
        $events->listen('app.booted', function (): void {
            // Extension point for plugins.
        }, 100);
    }
}
