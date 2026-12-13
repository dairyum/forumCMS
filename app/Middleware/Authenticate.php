<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use Closure;

class Authenticate
{
    public function __construct(
        private readonly Auth $auth,
        private readonly Session $session
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->auth->check()) {
            return $next($request);
        }

        if ($request->wantsJson()) {
            return Response::json(['error' => __('auth.unauthenticated')], 401);
        }

        $this->session->put('__intended', $request->uri());
        $this->session->flash('error', __('auth.login_required'));

        return Response::redirect(route('login'));
    }
}
