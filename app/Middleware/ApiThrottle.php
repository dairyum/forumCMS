<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Config;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\TooManyRequestsException;
use Closure;

class ApiThrottle
{
    public function __construct(
        private readonly RateLimiter $limiter,
        private readonly Config $config
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $max = max(1, (int) $this->config->get('api.rate_limit', 60));
        $window = max(1, (int) $this->config->get('api.rate_window', 60));
        $key = 'api:' . $request->ip() . ':' . $request->method() . ':' . $request->path();

        [$allowed, $remaining, $retryAfter] = $this->limiter->attempt($key, $max, $window);

        if (!$allowed) {
            throw new TooManyRequestsException(__('errors.too_many_requests'), $retryAfter);
        }

        $response = $next($request);

        return $response->withHeader('X-RateLimit-Limit', (string) $max)
            ->withHeader('X-RateLimit-Remaining', (string) $remaining);
    }
}
