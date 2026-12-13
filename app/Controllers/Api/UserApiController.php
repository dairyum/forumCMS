<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\NotFoundException;

class UserApiController extends Controller
{
    public function show(Request $request): Response
    {
        $db = $this->container->make(Database::class);
        $user = $db->first(
            'SELECT u.id, u.username, u.display_name, u.avatar_path, u.cover_path, u.created_at, u.last_seen_at,
                    u.reputation, u.level, u.posts, u.topics, u.status,
                    p.bio, p.location, p.website, r.name AS role_name, r.color AS role_color
             FROM users u
             LEFT JOIN user_profiles p ON p.user_id = u.id
             LEFT JOIN roles r ON r.id = u.role_id
             WHERE u.id = ? AND u.deleted_at IS NULL',
            [(int) $request->routeParam('id')]
        );

        if ($user === null || $user['status'] !== 'active') {
            throw new NotFoundException();
        }

        $user['is_online'] = $user['last_seen_at'] !== null && strtotime((string) $user['last_seen_at'] . ' UTC') > time() - 300;
        $user['avatar'] = avatar_url($user, 128);
        unset($user['avatar_path']);

        return $this->json(['data' => $user]);
    }
}
