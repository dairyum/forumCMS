<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\Gate;
use App\Core\Paginator;
use App\Core\Request;

class ForumRepository
{
    public function __construct(
        private readonly Database $db,
        private readonly Gate $gate
    ) {
    }

    /**
     * Categories with their visible forums and last activity, ready for the
     * forum index.
     *
     * @return array<int, array<string, mixed>>
     */
    public function index(): array
    {
        $categories = $this->db->select(
            'SELECT * FROM categories WHERE is_visible = 1 ORDER BY position ASC, name ASC'
        );

        $forums = $this->db->select(
            'SELECT f.*, c.name AS category_name, c.slug AS category_slug,
                    u.username AS last_topic_author, u.display_name AS last_topic_author_name,
                    t.title AS last_topic_title, t.slug AS last_topic_slug, t.last_post_at AS topic_last_post_at
             FROM forums f
             JOIN categories c ON c.id = f.category_id
             LEFT JOIN topics t ON t.id = f.last_topic_id AND t.deleted_at IS NULL
             LEFT JOIN users u ON u.id = t.user_id
             WHERE f.is_visible = 1 AND c.is_visible = 1
             ORDER BY f.position ASC, f.name ASC'
        );

        $visible = [];

        foreach ($forums as $forum) {
            if ($this->canView($forum)) {
                $visible[(int) $forum['category_id']][] = $forum;
            }
        }

        $result = [];

        foreach ($categories as $category) {
            $categoryForums = $visible[(int) $category['id']] ?? [];

            if ($categoryForums === []) {
                continue;
            }

            $result[] = [
                'category' => $category,
                'forums' => $categoryForums,
            ];
        }

        return $result;
    }

    /** @param array<string, mixed> $forum */
    public function canView(array $forum): bool
    {
        if ((int) ($forum['is_visible'] ?? 0) !== 1) {
            return false;
        }

        if ((int) ($forum['is_private'] ?? 0) === 1) {
            if (!auth_check()) {
                return false;
            }

            return $this->gate->allows('forum.view_private', [
                'forum_id' => (int) $forum['id'],
                'category_id' => (int) ($forum['category_id'] ?? 0),
            ]);
        }

        return true;
    }

    /** @return array<string, mixed>|null */
    public function findBySlug(string $slug): ?array
    {
        return $this->db->first(
            'SELECT f.*, c.name AS category_name, c.slug AS category_slug, c.id AS category_id,
                    p.name AS parent_name, p.slug AS parent_slug
             FROM forums f
             JOIN categories c ON c.id = f.category_id
             LEFT JOIN forums p ON p.id = f.parent_id
             WHERE f.slug = ? AND f.is_visible = 1
             LIMIT 1',
            [$slug]
        );
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->first('SELECT * FROM forums WHERE id = ? LIMIT 1', [$id]);
    }

    /** @return array<int, array<string, mixed>> */
    public function subforums(int $forumId): array
    {
        $rows = $this->db->select(
            'SELECT f.*, t.title AS last_topic_title, t.slug AS last_topic_slug
             FROM forums f
             LEFT JOIN topics t ON t.id = f.last_topic_id
             WHERE f.parent_id = ? AND f.is_visible = 1
             ORDER BY f.position ASC, f.name ASC',
            [$forumId]
        );

        return array_values(array_filter($rows, fn (array $row): bool => $this->canView($row)));
    }

    /** @return array<int, array<string, mixed>> */
    public function allForAdmin(): array
    {
        return $this->db->select(
            'SELECT f.*, c.name AS category_name, p.name AS parent_name
             FROM forums f
             JOIN categories c ON c.id = f.category_id
             LEFT JOIN forums p ON p.id = f.parent_id
             ORDER BY c.position ASC, c.name ASC, f.position ASC, f.name ASC'
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function categories(): array
    {
        return $this->db->select('SELECT * FROM categories ORDER BY position ASC, name ASC');
    }

    /** @return array<string, mixed> */
    public function stats(): array
    {
        return [
            'forums' => (int) $this->db->scalar('SELECT COUNT(*) FROM forums WHERE is_visible = 1'),
            'topics' => (int) $this->db->scalar('SELECT COUNT(*) FROM topics WHERE deleted_at IS NULL AND is_approved = 1'),
            'posts' => (int) $this->db->scalar('SELECT COUNT(*) FROM posts WHERE deleted_at IS NULL AND is_approved = 1'),
            'members' => (int) $this->db->scalar('SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND status = ?', ['active']),
            'latest_member' => $this->db->first(
                'SELECT username, display_name, created_at FROM users WHERE deleted_at IS NULL AND status = ? ORDER BY id DESC LIMIT 1',
                ['active']
            ),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public function latestTopics(int $limit = 5): array
    {
        $rows = $this->db->select(
            'SELECT t.id, t.title, t.slug, t.last_post_at, t.posts_count, f.slug AS forum_slug, f.name AS forum_name,
                    u.username, u.display_name
             FROM topics t
             JOIN forums f ON f.id = t.forum_id
             LEFT JOIN users u ON u.id = t.user_id
             WHERE t.deleted_at IS NULL AND t.is_approved = 1 AND t.is_private = 0 AND f.is_visible = 1 AND f.is_private = 0
             ORDER BY t.last_post_at DESC, t.id DESC
             LIMIT ' . max(1, min(50, $limit))
        );

        return $rows;
    }

    /**
     * Community feed with first post excerpt, author and participant avatars.
     *
     * @return array<int, array<string, mixed>>
     */
    public function feed(string $sort = 'newest', int $limit = 8): array
    {
        $orderBy = match ($sort) {
            'popular' => 't.is_pinned DESC, (t.reactions_count * 3 + t.posts_count) DESC, t.last_post_at DESC',
            'recent' => 't.is_pinned DESC, t.last_post_at DESC, t.id DESC',
            default => 't.is_pinned DESC, t.created_at DESC, t.id DESC',
        };

        $rows = $this->db->select(
            'SELECT t.id, t.title, t.slug, t.created_at, t.last_post_at, t.posts_count, t.reactions_count,
                    t.is_pinned, t.is_featured, t.is_solved, t.status, t.last_post_id,
                    f.name AS forum_name, f.slug AS forum_slug, f.id AS forum_id,
                    u.username, u.display_name, u.avatar_path,
                    r.name AS role_name, r.slug AS role_slug, r.color AS role_color,
                    (SELECT p.content_plain FROM posts p
                     WHERE p.topic_id = t.id AND p.deleted_at IS NULL AND p.is_approved = 1
                     ORDER BY p.id ASC LIMIT 1) AS first_post_text,
                    (SELECT p.content FROM posts p
                     WHERE p.topic_id = t.id AND p.deleted_at IS NULL AND p.is_approved = 1
                     ORDER BY p.id ASC LIMIT 1) AS first_post_html,
                    lu.username AS last_username, lu.display_name AS last_display_name, lu.avatar_path AS last_avatar_path
             FROM topics t
             JOIN forums f ON f.id = t.forum_id
             LEFT JOIN users u ON u.id = t.user_id
             LEFT JOIN roles r ON r.id = u.role_id
             LEFT JOIN posts lp ON lp.id = t.last_post_id
             LEFT JOIN users lu ON lu.id = lp.user_id
             WHERE t.deleted_at IS NULL AND t.is_approved = 1 AND t.is_private = 0
               AND t.scheduled_at IS NULL AND f.is_visible = 1 AND f.is_private = 0
             ORDER BY ' . $orderBy . '
             LIMIT ' . max(1, min(30, $limit))
        );

        if ($rows === []) {
            return [];
        }

        $ids = array_map(static fn (array $row): int => (int) $row['id'], $rows);
        $participants = $this->db->select(
            'SELECT p.topic_id, u.username, u.display_name, u.avatar_path, MAX(p.created_at) AS last_at
             FROM posts p
             JOIN users u ON u.id = p.user_id
             WHERE p.topic_id IN (' . implode(',', array_map('intval', $ids)) . ')
               AND p.user_id IS NOT NULL AND p.deleted_at IS NULL
             GROUP BY p.topic_id, u.username, u.display_name, u.avatar_path
             ORDER BY p.topic_id ASC, last_at DESC'
        );

        $grouped = [];

        foreach ($participants as $participant) {
            $topicId = (int) $participant['topic_id'];

            if (count($grouped[$topicId] ?? []) < 4) {
                $grouped[$topicId][] = $participant;
            }
        }

        foreach ($rows as &$row) {
            $row['participants'] = $grouped[(int) $row['id']] ?? [];
            $row['replies_count'] = max(0, (int) $row['posts_count'] - 1);
        }

        unset($row);

        return $rows;
    }

    public function markRead(int $userId, int $forumId): void
    {
        $this->db->execute(
            'INSERT INTO forum_reads (user_id, forum_id, last_read_at) VALUES (?, ?, UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE last_read_at = UTC_TIMESTAMP()',
            [$userId, $forumId]
        );

        $this->db->execute(
            'INSERT INTO topic_reads (user_id, topic_id, last_read_at)
             SELECT ?, id, UTC_TIMESTAMP() FROM topics WHERE forum_id = ? AND deleted_at IS NULL
             ON DUPLICATE KEY UPDATE last_read_at = UTC_TIMESTAMP()',
            [$userId, $forumId]
        );
    }

    public function unreadCount(int $userId, int $forumId): int
    {
        return (int) $this->db->scalar(
            'SELECT COUNT(*) FROM topics t
             LEFT JOIN topic_reads tr ON tr.topic_id = t.id AND tr.user_id = ?
             WHERE t.forum_id = ? AND t.deleted_at IS NULL AND t.is_approved = 1
               AND (tr.last_read_at IS NULL OR t.last_post_at > tr.last_read_at)',
            [$userId, $forumId]
        );
    }

    public function paginateTopics(int $forumId, Request $request, int $perPage = 25): array
    {
        $sort = (string) $request->query('sort', 'latest');
        $orderBy = match ($sort) {
            'popular' => 't.is_pinned DESC, t.reactions_count DESC, t.last_post_at DESC',
            'replies' => 't.is_pinned DESC, t.posts_count DESC, t.last_post_at DESC',
            'views' => 't.is_pinned DESC, t.views_count DESC, t.last_post_at DESC',
            default => 't.is_pinned DESC, t.last_post_at DESC, t.id DESC',
        };

        $where = 't.forum_id = ? AND t.deleted_at IS NULL AND t.is_approved = 1';
        $bindings = [$forumId];

        if ($request->query('filter') === 'unanswered') {
            $where .= ' AND t.posts_count <= 1';
        }

        if ((int) $request->query('prefix', 0) > 0) {
            $where .= ' AND t.prefix_id = ?';
            $bindings[] = (int) $request->query('prefix');
        }

        $tag = trim((string) $request->query('tag', ''));

        if ($tag !== '') {
            $where .= ' AND t.id IN (SELECT tt.topic_id FROM topic_tags tt JOIN tags tg ON tg.id = tt.tag_id WHERE tg.slug = ?)';
            $bindings[] = $tag;
        }

        $total = (int) $this->db->scalar('SELECT COUNT(*) FROM topics t WHERE ' . $where, $bindings);
        $paginator = Paginator::fromRequest($request, $total, $perPage);

        $rows = $this->db->select(
            'SELECT t.*, u.username, u.display_name, u.avatar_path,
                    lp.created_at AS last_post_at_display,
                    lu.username AS last_post_username, lu.display_name AS last_post_display_name,
                    (SELECT COUNT(*) FROM posts p WHERE p.topic_id = t.id AND p.deleted_at IS NULL AND p.is_approved = 1) AS real_posts,
                    pr.name AS prefix_name, pr.color AS prefix_color
             FROM topics t
             LEFT JOIN users u ON u.id = t.user_id
             LEFT JOIN posts lp ON lp.id = t.last_post_id
             LEFT JOIN users lu ON lu.id = lp.user_id
             LEFT JOIN topic_prefixes pr ON pr.id = t.prefix_id
             WHERE ' . $where . '
             ORDER BY ' . $orderBy . '
             LIMIT ' . $paginator->perPage . ' OFFSET ' . $paginator->offset(),
            $bindings
        );

        return ['topics' => $rows, 'paginator' => $paginator];
    }
}
