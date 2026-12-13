<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\NotificationService;

class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->requireUser();
        $db = $this->container->make(Database::class);
        $total = (int) $db->scalar('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [(int) $user['id']]);
        $paginator = Paginator::fromRequest($request, $total, 25);

        $notifications = $db->select(
            'SELECT n.*, u.username AS actor_username, u.display_name AS actor_name, u.avatar_path AS actor_avatar
             FROM notifications n
             LEFT JOIN users u ON u.id = n.actor_id
             WHERE n.user_id = ?
             ORDER BY n.created_at DESC, n.id DESC
             LIMIT ' . $paginator->perPage . ' OFFSET ' . $paginator->offset(),
            [(int) $user['id']]
        );

        return $this->view('notifications.index', [
            'title' => __('nav.notifications'),
            'notifications' => $notifications,
            'paginator' => $paginator,
            'activePage' => 'notifications',
        ]);
    }

    public function markRead(Request $request): Response
    {
        $user = $this->requireUser();
        $service = $this->container->make(NotificationService::class);
        $service->markRead((int) $request->routeParam('id'), (int) $user['id']);
        $unread = $service->unreadCount((int) $user['id']);

        if ($request->wantsJson()) {
            return $this->json(['ok' => true, 'unread' => $unread]);
        }

        return $this->back($request);
    }

    public function markAllRead(Request $request): Response
    {
        $user = $this->requireUser();
        $service = $this->container->make(NotificationService::class);
        $service->markAllRead((int) $user['id']);

        if ($request->wantsJson()) {
            return $this->json(['ok' => true, 'unread' => 0]);
        }

        $this->container->make(Session::class)->flash('success', __('community.notifications.all_read'));

        return $this->back($request);
    }

    public function destroy(Request $request): Response
    {
        $user = $this->requireUser();
        $service = $this->container->make(NotificationService::class);
        $service->delete((int) $request->routeParam('id'), (int) $user['id']);

        if ($request->wantsJson()) {
            return $this->json(['ok' => true, 'unread' => $service->unreadCount((int) $user['id'])]);
        }

        return $this->back($request);
    }
}
