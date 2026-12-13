<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Str;
use App\Exceptions\ValidationException;
use App\Services\AuthService;

class AuthApiController extends Controller
{
    public function login(Request $request): Response
    {
        $input = $request->json() ?: $request->all();
        $login = trim((string) ($input['login'] ?? $input['email'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $deviceName = mb_substr((string) ($input['device_name'] ?? 'API token'), 0, 120);

        if ($login === '' || $password === '') {
            return Response::json(['error' => 'login and password are required.', 'code' => 'validation_error'], 422);
        }

        $auth = $this->container->make(Auth::class);
        $user = $auth->attempt($login, $password, false, $request->ip());

        if ($user === false) {
            return Response::json(['error' => 'Invalid credentials.', 'code' => 'invalid_credentials'], 401);
        }

        if (!empty($user['__requires_2fa'])) {
            return Response::json(['error' => 'Two-factor authentication is required. Use the web interface.', 'code' => 'two_factor_required'], 403);
        }

        $plain = Str::random(32);
        $this->container->make(Database::class)->insert('api_tokens', [
            'user_id' => (int) $user['id'],
            'name' => $deviceName,
            'token_hash' => hash('sha256', $plain),
            'scopes' => json_encode(['*']),
            'created_at' => utc_now(),
        ]);

        return $this->json([
            'token' => $plain,
            'token_type' => 'Bearer',
            'expires_at' => null,
            'user' => $this->publicUser($user),
        ]);
    }

    public function register(Request $request): Response
    {
        $input = $request->json() ?: $request->all();
        $validator = $this->container->make(\App\Core\Validator::class);

        if (!$validator->validate($input, [
            'username' => 'required|username|unique:users,username',
            'email' => 'required|email|max:190|unique:users,email',
            'password' => 'required|string|min:10|password_policy',
        ])) {
            return Response::json(['error' => 'Validation failed.', 'errors' => $validator->errors()], 422);
        }

        $result = $this->container->make(AuthService::class)->register([
            'username' => (string) $input['username'],
            'email' => strtolower((string) $input['email']),
            'password' => (string) $input['password'],
            'locale' => (string) ($input['locale'] ?? 'es'),
        ], $request);

        $token = null;
        $user = $this->container->make(Database::class)->first('SELECT * FROM users WHERE id = ?', [$result['user_id']]);

        if ($result['status'] === 'active' && $user !== null) {
            $plain = Str::random(32);
            $this->container->make(Database::class)->insert('api_tokens', [
                'user_id' => (int) $user['id'],
                'name' => 'Registration',
                'token_hash' => hash('sha256', $plain),
                'scopes' => json_encode(['*']),
                'created_at' => utc_now(),
            ]);
            $token = $plain;
        }

        return $this->json([
            'user' => $user !== null ? $this->publicUser($user) : null,
            'status' => $result['status'],
            'token' => $token,
        ], 201);
    }

    private function publicUser(array $user): array
    {
        return [
            'id' => (int) $user['id'],
            'username' => $user['username'],
            'display_name' => $user['display_name'],
            'email' => $user['email'],
            'avatar' => avatar_url($user, 96),
            'reputation' => (int) ($user['reputation'] ?? 0),
            'level' => (int) ($user['level'] ?? 1),
            'created_at' => $user['created_at'] ?? null,
        ];
    }
}
