<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use Closure;

class ApiAuthenticate
{
    public function __construct(
        private readonly Database $db,
        private readonly Auth $auth
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if ($token === null || preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            return Response::json(['error' => 'Unauthenticated.', 'code' => 'authentication_required'], 401);
        }

        $row = $this->db->first(
            'SELECT t.*, u.id AS uid, u.username, u.email, u.display_name, u.role_id, u.status, u.is_super_admin,
                    u.email_verified_at, u.avatar_path, u.locale, u.timezone, u.reputation, u.xp, u.level,
                    u.posts, u.topics, u.deleted_at, r.slug AS role_slug
             FROM api_tokens t
             JOIN users u ON u.id = t.user_id
             LEFT JOIN roles r ON r.id = u.role_id
             WHERE t.token_hash = ? AND t.revoked_at IS NULL
               AND (t.expires_at IS NULL OR t.expires_at > UTC_TIMESTAMP())
             LIMIT 1',
            [hash('sha256', $token)]
        );

        if ($row === null || $row['deleted_at'] !== null || $row['status'] !== 'active') {
            return Response::json(['error' => 'Unauthenticated.', 'code' => 'authentication_required'], 401);
        }

        $user = [
            'id' => (int) $row['uid'],
            'username' => $row['username'],
            'email' => $row['email'],
            'display_name' => $row['display_name'],
            'role_id' => (int) $row['role_id'],
            'status' => $row['status'],
            'is_super_admin' => (int) $row['is_super_admin'],
            'email_verified_at' => $row['email_verified_at'],
            'avatar_path' => $row['avatar_path'],
            'locale' => $row['locale'],
            'timezone' => $row['timezone'],
            'reputation' => (int) $row['reputation'],
            'xp' => (int) $row['xp'],
            'level' => (int) $row['level'],
            'posts' => (int) $row['posts'],
            'topics' => (int) $row['topics'],
            'role_slug' => $row['role_slug'],
        ];

        $this->auth->setUser($user);
        $this->db->execute('UPDATE api_tokens SET last_used_at = UTC_TIMESTAMP() WHERE id = ?', [(int) $row['id']]);

        return $next($request);
    }
}
