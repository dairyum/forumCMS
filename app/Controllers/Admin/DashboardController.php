<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Settings;
use App\Core\Request;
use App\Core\Response;
use App\Core\Translator;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('admin.access');
        $db = $this->container->make(Database::class);
        $settings = $this->container->make(Settings::class);

        $stats = [
            'users' => (int) $db->scalar('SELECT COUNT(*) FROM users WHERE deleted_at IS NULL'),
            'active_users' => (int) $db->scalar('SELECT COUNT(*) FROM users WHERE status = ? AND deleted_at IS NULL', ['active']),
            'new_users_today' => (int) $db->scalar('SELECT COUNT(*) FROM users WHERE created_at >= UTC_DATE()'),
            'topics' => (int) $db->scalar('SELECT COUNT(*) FROM topics WHERE deleted_at IS NULL'),
            'posts' => (int) $db->scalar('SELECT COUNT(*) FROM posts WHERE deleted_at IS NULL'),
            'reactions' => (int) $db->scalar('SELECT COUNT(*) FROM post_reactions'),
            'reports' => (int) $db->scalar('SELECT COUNT(*) FROM reports WHERE status IN (?, ?)', ['open', 'in_review']),
            'pending_topics' => (int) $db->scalar('SELECT COUNT(*) FROM topics WHERE is_approved = 0 AND deleted_at IS NULL'),
            'online' => (int) $db->scalar('SELECT COUNT(*) FROM users WHERE last_seen_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 5 MINUTE)'),
            'queue' => (int) $db->scalar('SELECT COUNT(*) FROM jobs WHERE reserved_at IS NULL'),
        ];

        $storage = 0;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(storage_path('uploads'), \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $storage += (int) $file->getSize();
            }
        }

        $latestUsers = $db->select(
            'SELECT u.id, u.username, u.display_name, u.avatar_path, u.status, u.created_at, r.name AS role_name, r.color AS role_color
             FROM users u LEFT JOIN roles r ON r.id = u.role_id
             WHERE u.deleted_at IS NULL ORDER BY u.id DESC LIMIT 6'
        );

        $latestTopics = $db->select(
            'SELECT t.id, t.title, t.slug, t.created_at, t.posts_count, f.name AS forum_name, u.username, u.display_name
             FROM topics t JOIN forums f ON f.id = t.forum_id
             LEFT JOIN users u ON u.id = t.user_id
             WHERE t.deleted_at IS NULL ORDER BY t.id DESC LIMIT 6'
        );

        $latestReports = $db->select(
            'SELECT r.*, u.username AS reporter FROM reports r
             LEFT JOIN users u ON u.id = r.reporter_id
             WHERE r.status IN (?, ?) ORDER BY r.id DESC LIMIT 5',
            ['open', 'in_review']
        );

        $activity = [];

        for ($day = 6; $day >= 0; $day--) {
            $date = gmdate('Y-m-d', strtotime('-' . $day . ' days'));
            $activity[] = [
                'date' => $date,
                'users' => (int) $db->scalar('SELECT COUNT(*) FROM users WHERE DATE(created_at) = ?', [$date]),
                'posts' => (int) $db->scalar('SELECT COUNT(*) FROM posts WHERE DATE(created_at) = ?', [$date]),
            ];
        }

        $maxActivity = max(array_merge(array_column($activity, 'posts'), array_column($activity, 'users'), [1]));

        return $this->view('admin.dashboard', [
            'title' => __('admin.dashboard'),
            'stats' => $stats,
            'latestUsers' => $latestUsers,
            'latestTopics' => $latestTopics,
            'latestReports' => $latestReports,
            'activity' => $activity,
            'maxActivity' => $maxActivity,
            'storageBytes' => $storage,
            'dbVersion' => (string) $db->scalar('SELECT VERSION()'),
            'cronDue' => (int) $db->scalar('SELECT COUNT(*) FROM scheduled_tasks WHERE is_active = 1 AND (next_run_at IS NULL OR next_run_at <= UTC_TIMESTAMP())'),
            'settings' => $settings,
            'activePage' => 'admin.dashboard',
        ]);
    }
}
