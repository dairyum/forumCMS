<?php

declare(strict_types=1);

namespace App\Controllers\Moderation;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Services\NotificationService;
use App\Services\ReportService;

class ModerationController extends Controller
{
    public function index(Request $request): Response
    {
        $this->requireModerator();
        $db = $this->container->make(Database::class);

        $reports = $db->select(
            'SELECT r.*, u.username AS reporter_name, u.display_name AS reporter_display, u.avatar_path AS reporter_avatar
             FROM reports r LEFT JOIN users u ON u.id = r.reporter_id
             WHERE r.status IN (?, ?)
             ORDER BY r.created_at ASC LIMIT 40',
            ['open', 'in_review']
        );

        $pendingTopics = $db->select(
            'SELECT t.id, t.title, t.slug, t.created_at, f.name AS forum_name, u.username, u.display_name
             FROM topics t JOIN forums f ON f.id = t.forum_id LEFT JOIN users u ON u.id = t.user_id
             WHERE t.is_approved = 0 AND t.deleted_at IS NULL
             ORDER BY t.created_at ASC LIMIT 40'
        );

        $pendingPosts = $db->select(
            'SELECT p.id, p.content, p.created_at, t.title, t.slug, t.id AS topic_id, u.username, u.display_name
             FROM posts p JOIN topics t ON t.id = p.topic_id LEFT JOIN users u ON u.id = p.user_id
             WHERE p.is_approved = 0 AND p.deleted_at IS NULL
             ORDER BY p.created_at ASC LIMIT 40'
        );

        return $this->view('moderation.index', [
            'title' => __('admin.moderation_queue'),
            'reports' => $reports,
            'pendingTopics' => $pendingTopics,
            'pendingPosts' => $pendingPosts,
            'activePage' => 'moderation',
        ]);
    }

    public function reports(Request $request): Response
    {
        return $this->index($request);
    }

    public function resolve(Request $request): Response
    {
        $this->requireModerator();
        $moderator = $this->requireUser();
        $reportId = (int) $request->routeParam('id');
        $status = (string) $request->input('status', 'resolved');

        if (!in_array($status, ['resolved', 'rejected'], true)) {
            throw new ValidationException(['status' => [__('errors.bad_request')]]);
        }

        $this->container->make(ReportService::class)->resolve(
            $reportId,
            $moderator,
            $status,
            (string) $request->input('resolution_note', '')
        );

        $this->container->make(Database::class)->insert('moderation_logs', [
            'moderator_id' => (int) $moderator['id'],
            'action' => 'report.' . $status,
            'object_type' => 'report',
            'object_id' => $reportId,
            'notes' => mb_substr((string) $request->input('resolution_note', ''), 0, 2000),
            'ip_address' => $request->ip(),
            'created_at' => utc_now(),
        ]);

        $this->container->make(Session::class)->flash('success', __('admin.report_resolved'));

        return $this->redirect(route('moderation.index'));
    }

    public function warn(Request $request): Response
    {
        $this->requireModerator();
        $moderator = $this->requireUser();
        $db = $this->container->make(Database::class);
        $userId = (int) $request->routeParam('userId');
        $target = $db->first('SELECT * FROM users WHERE id = ?', [$userId]);

        if ($target === null) {
            throw new NotFoundException();
        }

        $validator = $this->container->make(\App\Core\Validator::class);

        if (!$validator->validate($request->all(), [
            'points' => 'required|integer|min:1|max:30',
            'reason' => 'required|string|min:3|max:255',
            'days' => 'nullable|integer|min:0|max:3650',
        ])) {
            throw new ValidationException($validator->errors());
        }

        $points = (int) $request->input('points');
        $days = (int) $request->input('days', 0);
        $reason = mb_substr((string) $request->input('reason'), 0, 255);

        $db->transaction(function () use ($db, $userId, $moderator, $points, $days, $reason): void {
            $db->insert('warnings', [
                'user_id' => $userId,
                'issued_by' => (int) $moderator['id'],
                'points' => $points,
                'reason' => $reason,
                'expires_at' => $days > 0 ? gmdate('Y-m-d H:i:s', time() + ($days * 86400)) : null,
                'created_at' => utc_now(),
            ]);

            $db->execute(
                'UPDATE users SET warning_points = (
                    SELECT COALESCE(SUM(points), 0) FROM warnings
                    WHERE user_id = ? AND revoked_at IS NULL AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())
                ) WHERE id = ?',
                [$userId, $userId]
            );

            $db->insert('moderation_logs', [
                'moderator_id' => (int) $moderator['id'],
                'action' => 'user.warn',
                'object_type' => 'user',
                'object_id' => $userId,
                'notes' => $reason,
                'meta' => json_encode(['points' => $points, 'days' => $days]),
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'created_at' => utc_now(),
            ]);
        });

        $this->container->make(NotificationService::class)->create([
            'user_id' => $userId,
            'actor_id' => (int) $moderator['id'],
            'type' => 'warning',
            'title' => __('community.notifications.warning'),
            'body' => $reason,
            'url' => route('settings.index'),
            'icon' => 'alert',
            'object_type' => 'user',
            'object_id' => $userId,
        ]);

        $this->container->make(Session::class)->flash('success', __('admin.user_updated'));

        return $this->back($request, route('moderation.index'));
    }

    private function requireModerator(): void
    {
        if (!can('moderation.access')) {
            abort(403);
        }
    }
}
