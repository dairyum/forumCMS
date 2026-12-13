<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use Closure;
use Throwable;

/**
 * Global security headers with a per-request CSP nonce.
 */
class SecurityHeaders
{
    public function __construct(private readonly Config $config)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $nonce = base64_encode(random_bytes(18));
        $request->setAttribute('csp_nonce', $nonce);

        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            throw $exception;
        }

        $secure = $request->isSecure();
        $hosts = [
            "'self'",
        ];

        $csp = [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
            "object-src 'none'",
            "img-src 'self' data: https:",
            "font-src 'self' data:",
            "style-src 'self' 'unsafe-inline'",
            "script-src 'self' 'nonce-" . $nonce . "'",
            "connect-src 'self'" . ($secure ? ' https:' : ''),
            "frame-src 'self' https://www.youtube.com https://player.vimeo.com https://www.youtube-nocookie.com",
            "media-src 'self' https:",
            "manifest-src 'self'",
            "worker-src 'self'",
        ];

        if ($secure) {
            $csp[] = 'upgrade-insecure-requests';
        }

        $response->withHeader('Content-Security-Policy', implode('; ', $csp))
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('X-Frame-Options', 'DENY')
            ->withHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->withHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()')
            ->withHeader('Cross-Origin-Opener-Policy', 'same-origin')
            ->withHeader('X-XSS-Protection', '0');

        if ($secure) {
            $response->withHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
