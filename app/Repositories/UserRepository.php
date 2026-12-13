<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\Paginator;
use App\Core\Request;

class UserRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->first('SELECT * FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1', [$id]);
    }

    /** @return array<string, mixed>|null */
    public function findByUsername(string $username): ?array
    {
        return $this->db->first(
            'SELECT u.*, r.slug AS role_slug, r.name AS role_name, r.color AS role_color
             FROM users u LEFT JOIN roles r ON r.id = u.role_id
             WHERE u.username = ? AND u.deleted_at IS NULL LIMIT 1',
            [$username]
        );
    }

    /** @return array<string, mixed>|null */
    public function profile(string $username): ?array
    {
        $user = $this->db->first(
            'SELECT u.id, u.username, u.display_name, u.avatar_path, u.cover_path, u.created_at,
                    u.last_seen_at, u.reputation, u.xp, u.level, u.posts, u.topics, u.status,
                    u.role_id, u.locale, u.timezone,
                    r.slug AS role_slug, r.name AS role_name, r.color AS role_color,
                    p.bio AS profile_bio, p.location, p.website, p.social, p.signature,
                    pref.show_online, pref.privacy
             FROM users u
             LEFT JOIN roles r ON r.id = u.role_id
             LEFT JOIN user_profiles p ON p.user_id = u.id
             LEFT JOIN user_preferences pref ON pref.user_id = u.id
             WHERE u.username = ? AND u.deleted_at IS NULL
             LIMIT 1',
            [$username]
        );

        if ($user === null) {
            return null;
        }

        $counts = $this->db->first(
            'SELECT
                (SELECT COUNT(*) FROM posts p WHERE p.user_id = ? AND p.deleted_at IS NULL) AS posts_count,
                (SELECT COUNT(*) FROM topics t WHERE t.user_id = ? AND t.deleted_at IS NULL) AS topics_count,
                (SELECT COUNT(*) FROM post_reactions pr JOIN posts p ON p.id = pr.post_id WHERE p.user_id = ?) AS reactions_received,
                (SELECT COUNT(*) FROM topics t WHERE t.solved_post_id IN (SELECT id FROM posts WHERE user_id = ?)) AS solutions,
                (SELECT COUNT(*) FROM user_followers WHERE followed_id = ?) AS followers_count,
                (SELECT COUNT(*) FROM user_followers WHERE follower_id = ?) AS following_count',
            [(int) $user['id'], (int) $user['id'], (int) $user['id'], (int) $user['id'], (int) $user['id'], (int) $user['id']]
        );

        $user = array_merge($user, $counts ?? []);
        $user['show_online'] = (int) ($user['show_online'] ?? 1);
        $user['is_online'] = $user['show_online'] === 1
            && $user['last_seen_at'] !== null
            && strtotime((string) $user['last_seen_at'] . ' UTC') > time() - 300;

        return $user;
    }

    /** @return array<int, array<string, mixed>> */
    public function badges(int $userId): array
    {
        return $this->db->select(
            'SELECT b.*, ub.awarded_at FROM user_badges ub JOIN badges b ON b.id = ub.badge_id
             WHERE ub.user_id = ? ORDER BY ub.awarded_at DESC',
            [$userId]
        );
    }

    public function paginateMembers(Request $request, int $perPage = 24): array
    {
        $search = trim((string) $request->query('q', ''));
        $sort = (string) $request->query('sort', 'recent');
        $where = 'u.deleted_at IS NULL AND u.status = ?';
        $bindings = ['active'];

        if ($search !== '') {
            $where .= ' AND (u.username LIKE ? OR u.display_name LIKE ?)';
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $search) . '%';
            $bindings[] = $like;
            $bindings[] = $like;
        }

        $order = match ($sort) {
            'posts' => 'u.posts DESC, u.id DESC',
            'reputation' => 'u.reputation DESC, u.id DESC',
            default => 'u.id DESC',
        };

        $total = (int) $this->db->scalar('SELECT COUNT(*) FROM users u WHERE ' . $where, $bindings);
        $paginator = Paginator::fromRequest($request, $total, $perPage);

        $rows = $this->db->select(
            'SELECT u.id, u.username, u.display_name, u.avatar_path, u.created_at, u.last_seen_at,
                    u.reputation, u.posts, u.topics, r.name AS role_name, r.color AS role_color
             FROM users u LEFT JOIN roles r ON r.id = u.role_id
             WHERE ' . $where . '
             ORDER BY ' . $order . '
             LIMIT ' . $paginator->perPage . ' OFFSET ' . $paginator->offset(),
            $bindings
        );

        return ['members' => $rows, 'paginator' => $paginator];
    }

    /** @return array<int, array<string, mixed>> */
    public function online(int $limit = 12): array
    {
        return $this->db->select(
            'SELECT u.id, u.username, u.display_name, u.avatar_path, u.last_seen_at, r.slug AS role_slug, r.name AS role_name, r.color AS role_color
             FROM users u LEFT JOIN roles r ON r.id = u.role_id
             LEFT JOIN user_preferences pref ON pref.user_id = u.id
             WHERE u.last_seen_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 5 MINUTE)
               AND u.status = ? AND u.deleted_at IS NULL AND COALESCE(pref.show_online, 1) = 1
             ORDER BY u.last_seen_at DESC
             LIMIT ' . max(1, min(50, $limit)),
            ['active']
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function recentActive(int $limit = 8): array
    {
        return $this->db->select(
            'SELECT u.id, u.username, u.display_name, u.avatar_path, u.last_seen_at, r.slug AS role_slug, r.name AS role_name, r.color AS role_color
             FROM users u LEFT JOIN roles r ON r.id = u.role_id
             WHERE u.status = ? AND u.deleted_at IS NULL
             ORDER BY u.last_seen_at IS NULL ASC, u.last_seen_at DESC, u.id DESC
             LIMIT ' . max(1, min(30, $limit)),
            ['active']
        );
    }

    public function isFollowing(int $followerId, int $followedId): bool
    {
        return (int) $this->db->scalar(
            'SELECT COUNT(*) FROM user_followers WHERE follower_id = ? AND followed_id = ?',
            [$followerId, $followedId]
        ) > 0;
    }

    public function isBlocked(int $blockerId, int $blockedId): bool
    {
        return (int) $this->db->scalar(
            'SELECT COUNT(*) FROM user_blocks WHERE blocker_id = ? AND blocked_id = ?',
            [$blockerId, $blockedId]
        ) > 0;
    }

    public function sessions(int $userId): array
    {
        return $this->db->select(
            'SELECT * FROM user_sessions WHERE user_id = ? AND revoked_at IS NULL ORDER BY last_activity DESC',
            [$userId]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function suggest(string $query, int $limit = 8): array
    {
        $query = trim($query);

        if ($query === '') {
            return [];
        }

        $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $query) . '%';

        return $this->db->select(
            'SELECT id, username, display_name, avatar_path FROM users
             WHERE (username LIKE ? OR display_name LIKE ?) AND status = ? AND deleted_at IS NULL
             ORDER BY username ASC LIMIT ' . max(1, min(20, $limit)),
            [$like, $like, 'active']
        );
    }

    public function updateCounters(int $userId): void
    {
        $this->db->execute(
            'UPDATE users u SET
                u.posts = (SELECT COUNT(*) FROM posts p WHERE p.user_id = u.id AND p.deleted_at IS NULL),
                u.topics = (SELECT COUNT(*) FROM topics t WHERE t.user_id = u.id AND t.deleted_at IS NULL)
             WHERE u.id = ?',
            [$userId]
        );
    }
}
