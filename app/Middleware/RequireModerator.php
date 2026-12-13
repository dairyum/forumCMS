<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Gate;
use App\Core\Request;
use App\Core\Response;
use Closure;

class RequireModerator
{
    public function __construct(private readonly Gate $gate)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (!$this->gate->allows('moderation.access')) {
            if ($request->wantsJson()) {
                return Response::json(['error' => __('errors.forbidden')], 403);
            }

            return Response::html('<h1>403</h1>', 403);
        }

        return $next($request);
    }
}
