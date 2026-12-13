<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;

class NotificationApiController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->container->make(\App\Core\Auth::class)->user();
        $db = $this->container->make(Database::class);
        $page = max(1, $request->integer('page', 1));
        $perPage = min(50, max(1, $request->integer('per_page', 25)));
        $total = (int) $db->scalar('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [(int) $user['id']]);
        $rows = $db->select(
            'SELECT id, type, title, body, url, is_read, read_at, created_at
             FROM notifications WHERE user_id = ?
             ORDER BY created_at DESC LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage),
            [(int) $user['id']]
        );

        return $this->json([
            'data' => $rows,
            'meta' => [
                'total' => $total,
                'unread' => (int) $db->scalar('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [(int) $user['id']]),
                'page' => $page,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function read(Request $request): Response
    {
        $user = $this->container->make(\App\Core\Auth::class)->user();
        $this->container->make(\App\Services\NotificationService::class)->markRead((int) $request->routeParam('id'), (int) $user['id']);

        return $this->json(['ok' => true]);
    }
}
