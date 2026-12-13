<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Encrypter;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Exceptions\TooManyRequestsException;
use App\Exceptions\ValidationException;
use App\Services\AuthService;
use App\Services\Totp;

class AuthController extends Controller
{
    public function showLogin(Request $request): Response
    {
        return $this->view('auth.login', [
            'title' => __('auth.login'),
            'activePage' => 'login',
        ]);
    }

    public function login(Request $request): Response
    {
        $validator = $this->container->make(\App\Core\Validator::class);

        if (!$validator->validate($request->all(), [
            'login' => 'required|string|max:190',
            'password' => 'required|string',
        ])) {
            throw new ValidationException($validator->errors());
        }

        $login = (string) $request->input('login');
        $password = (string) $request->input('password');
        $remember = $request->boolean('remember');
        $ip = $request->ip();
        $rateLimiter = $this->container->make(RateLimiter::class);

        [$ipAllowed, , $ipRetry] = $rateLimiter->attempt('login.ip:' . $ip, 20, 900);
        [$emailAllowed, , $emailRetry] = $rateLimiter->attempt('login.id:' . strtolower($login) . ':' . $ip, 8, 900);

        if (!$ipAllowed || !$emailAllowed) {
            throw new TooManyRequestsException(__('auth.too_many_attempts', ['minutes' => 15]), max($ipRetry, $emailRetry));
        }

        $auth = $this->container->make(Auth::class);
        $user = $auth->attempt($login, $password, $remember, $ip);

        $this->logAttempt($login, $ip, $request->userAgent(), $user !== false);

        if ($user === false) {
            $this->container->make(Session::class)->flash('error', __('auth.invalid_credentials'));

            return $this->redirect(route('login'));
        }

        $rateLimiter->clear('login.id:' . strtolower($login) . ':' . $ip);
        $rateLimiter->clear('login.ip:' . $ip);

        if (!empty($user['__requires_2fa'])) {
            return $this->redirect(route('two-factor.challenge'));
        }

        $this->container->make(Session::class)->flash('success', __('auth.login_success'));

        return $this->redirect($this->intendedUrl());
    }

    public function showRegister(Request $request): Response
    {
        return $this->view('auth.register', [
            'title' => __('auth.register'),
            'activePage' => 'register',
        ]);
    }

    public function register(Request $request): Response
    {
        if (!setting('site.registration_enabled', true)) {
            throw new ValidationException(['email' => [__('auth.registration_disabled')]]);
        }

        $validator = $this->container->make(\App\Core\Validator::class);

        if (!$validator->validate($request->all(), [
            'username' => 'required|username|unique:users,username',
            'email' => 'required|email|max:190|unique:users,email',
            'password' => 'required|string|confirmed|password_policy',
            'terms' => 'accepted',
        ])) {
            throw new ValidationException($validator->errors());
        }

        $result = $this->container->make(AuthService::class)->register([
            'username' => (string) $request->input('username'),
            'email' => strtolower((string) $request->input('email')),
            'password' => (string) $request->input('password'),
            'locale' => locale(),
        ], $request);

        $session = $this->container->make(Session::class);

        if ($result['status'] === 'active') {
            $this->container->make(Auth::class)->loginById($result['user_id'], false, $request->ip());
            $session->flash('success', __('auth.register_success'));
            $session->flash('status', __('auth.verify_email_text', ['email' => (string) $request->input('email')]));

            return $this->redirect(route('home'));
        }

        $session->flash('status', __('auth.registration_pending'));

        return $this->redirect(route('login'));
    }

    public function logout(Request $request): Response
    {
        $this->container->make(Auth::class)->logout();
        $this->container->make(Session::class)->flash('success', __('auth.logout_success'));

        return $this->redirect(route('home'));
    }

    public function showForgot(Request $request): Response
    {
        return $this->view('auth.forgot', [
            'title' => __('auth.reset_password'),
            'activePage' => 'login',
        ]);
    }

    public function sendReset(Request $request): Response
    {
        [$allowed, , $retryAfter] = $this->container->make(RateLimiter::class)->attempt(
            'password.email:' . $request->ip(),
            5,
            900
        );

        if (!$allowed) {
            throw new TooManyRequestsException(__('errors.too_many_requests'), $retryAfter);
        }

        $validator = $this->container->make(\App\Core\Validator::class);

        if (!$validator->validate($request->all(), ['email' => 'required|email'])) {
            throw new ValidationException($validator->errors());
        }

        $this->container->make(AuthService::class)->sendPasswordReset((string) $request->input('email'));
        $this->container->make(Session::class)->flash('status', __('auth.reset_sent'));

        return $this->redirect(route('password.request'));
    }

    public function showReset(Request $request): Response
    {
        $token = (string) $request->routeParam('token');
        $row = $this->container->make(AuthService::class)->validateResetToken($token);

        if ($row === null) {
            $this->container->make(Session::class)->flash('error', __('auth.reset_invalid'));

            return $this->redirect(route('password.request'));
        }

        return $this->view('auth.reset', [
            'title' => __('auth.choose_new_password'),
            'token' => $token,
            'email' => $row['email'],
            'activePage' => 'login',
        ]);
    }

    public function resetPassword(Request $request): Response
    {
        $validator = $this->container->make(\App\Core\Validator::class);

        if (!$validator->validate($request->all(), [
            'token' => 'required|string|size:64',
            'password' => 'required|string|confirmed|password_policy',
        ])) {
            throw new ValidationException($validator->errors());
        }

        $ok = $this->container->make(AuthService::class)->resetPassword(
            (string) $request->input('token'),
            (string) $request->input('password')
        );

        if (!$ok) {
            throw new ValidationException(['password' => [__('auth.reset_invalid')]]);
        }

        $this->container->make(Session::class)->flash('success', __('auth.reset_success'));

        return $this->redirect(route('login'));
    }

    public function verifyEmail(Request $request): Response
    {
        $user = $this->container->make(AuthService::class)->verifyEmail((string) $request->routeParam('token'));

        if ($user === null) {
            $this->container->make(Session::class)->flash('error', __('auth.verify_invalid'));

            return $this->redirect(route('login'));
        }

        $this->container->make(Session::class)->flash('success', __('auth.email_verified'));

        return $this->redirect(auth_check() ? route('home') : route('login'));
    }

    public function resendVerification(Request $request): Response
    {
        $user = $this->requireUser();
        $this->container->make(AuthService::class)->sendVerificationEmail($user);
        $this->container->make(Session::class)->flash('status', __('auth.verification_sent'));

        return $this->back($request);
    }

    public function showTwoFactor(Request $request): Response
    {
        $auth = $this->container->make(Auth::class);

        if ($auth->check()) {
            return $this->redirect(route('home'));
        }

        if ($auth->pendingTwoFactorUser() === null) {
            return $this->redirect(route('login'));
        }

        return $this->view('auth.two-factor', [
            'title' => __('auth.two_factor_title'),
            'activePage' => 'login',
        ]);
    }

    public function verifyTwoFactor(Request $request): Response
    {
        $auth = $this->container->make(Auth::class);

        if ($auth->pendingTwoFactorUser() === null) {
            $this->container->make(Session::class)->flash('error', __('auth.two_factor_invalid_link'));

            return $this->redirect(route('login'));
        }

        $code = (string) $request->input('code', '');

        if ($code === '') {
            $code = (string) $request->input('recovery_code', '');
        }

        $ok = $auth->completeTwoFactor(
            $code,
            $this->container->make(Totp::class),
            $this->container->make(Encrypter::class)
        );

        if (!$ok) {
            $this->container->make(Session::class)->flash('error', __('auth.invalid_two_factor'));

            return $this->redirect(route('two-factor.challenge'));
        }

        $this->container->make(Session::class)->flash('success', __('auth.login_success'));

        return $this->redirect($this->intendedUrl());
    }

    private function intendedUrl(): string
    {
        $session = $this->container->make(Session::class);
        $intended = $session->get('__intended');
        $session->forget('__intended');

        if (is_string($intended) && str_starts_with($intended, '/') && !str_starts_with($intended, '//')) {
            return $intended;
        }

        return route('home');
    }

    private function logAttempt(string $login, string $ip, string $agent, bool $successful): void
    {
        try {
            $this->container->make(Database::class)->insert('login_attempts', [
                'email' => filter_var($login, FILTER_VALIDATE_EMAIL) ? strtolower($login) : null,
                'ip_address' => $ip,
                'user_agent' => mb_substr($agent, 0, 500),
                'successful' => $successful ? 1 : 0,
                'created_at' => utc_now(),
            ]);
        } catch (\Throwable) {
        }
    }
}
