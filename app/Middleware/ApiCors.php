<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use Closure;

class ApiCors
{
    public function __construct(private readonly Config $config)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $origin = $request->header('origin');
        $allowed = (array) $this->config->get('api.cors.allowed_origins', []);
        $response = $next($request);

        if ($allowed === ['*']) {
            $response->withHeader('Access-Control-Allow-Origin', '*');
        } elseif ($origin !== null && in_array($origin, $allowed, true)) {
            $response->withHeader('Access-Control-Allow-Origin', $origin)
                ->withHeader('Vary', 'Origin');
        }

        $response->withHeader('Access-Control-Allow-Methods', implode(', ', (array) $this->config->get('api.cors.allowed_methods', [])))
            ->withHeader('Access-Control-Allow-Headers', implode(', ', (array) $this->config->get('api.cors.allowed_headers', [])))
            ->withHeader('Access-Control-Max-Age', (string) $this->config->get('api.cors.max_age', 86400))
            ->withHeader('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
