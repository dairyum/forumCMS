<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Exceptions\CsrfTokenMismatchException;
use Closure;

class VerifyCsrfToken
{
    /** @var array<int, string> */
    private array $except = [
        'api/*',
        'install/*',
    ];

    public function __construct(private readonly Session $session)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        if ($this->isExcepted($request->path())) {
            return $next($request);
        }

        $token = $request->input('_token');

        if (!is_string($token) || $token === '') {
            $token = $request->header('x-csrf-token');
        }

        if (!$this->session->validateCsrf(is_string($token) ? $token : null)) {
            throw new CsrfTokenMismatchException();
        }

        $this->checkOrigin($request);

        return $next($request);
    }

    private function isExcepted(string $path): bool
    {
        $path = trim($path, '/');

        foreach ($this->except as $pattern) {
            $regex = '#^' . str_replace('\*', '.*', preg_quote($pattern, '#')) . '$#';

            if (preg_match($regex, $path) === 1) {
                return true;
            }
        }

        return false;
    }

    private function checkOrigin(Request $request): void
    {
        $origin = $request->header('origin');
        $referer = $request->header('referer');

        if ($origin === null && $referer === null) {
            return;
        }

        $source = $origin ?? $referer;
        $host = parse_url($source, PHP_URL_HOST);
        $port = parse_url($source, PHP_URL_PORT);

        if ($host === null) {
            return;
        }

        $requestHost = parse_url($request->scheme() . '://' . $request->host(), PHP_URL_HOST);

        if ($host !== $requestHost) {
            throw new CsrfTokenMismatchException();
        }
    }
}
