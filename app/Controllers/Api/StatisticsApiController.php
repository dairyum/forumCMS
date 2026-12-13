<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;

class StatisticsApiController extends Controller
{
    public function index(Request $request): Response
    {
        $db = $this->container->make(Database::class);

        return $this->json([
            'data' => [
                'users' => (int) $db->scalar('SELECT COUNT(*) FROM users WHERE deleted_at IS NULL'),
                'active_users' => (int) $db->scalar('SELECT COUNT(*) FROM users WHERE status = ? AND deleted_at IS NULL', ['active']),
                'online' => (int) $db->scalar('SELECT COUNT(*) FROM users WHERE last_seen_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 5 MINUTE)'),
                'topics' => (int) $db->scalar('SELECT COUNT(*) FROM topics WHERE deleted_at IS NULL AND is_approved = 1'),
                'posts' => (int) $db->scalar('SELECT COUNT(*) FROM posts WHERE deleted_at IS NULL AND is_approved = 1'),
                'reactions' => (int) $db->scalar('SELECT COUNT(*) FROM post_reactions'),
                'latest_user' => $db->first('SELECT username, display_name, created_at FROM users WHERE status = ? AND deleted_at IS NULL ORDER BY id DESC LIMIT 1', ['active']),
                'generated_at' => gmdate('c'),
            ],
        ]);
    }
}
