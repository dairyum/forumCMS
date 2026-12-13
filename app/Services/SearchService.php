<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Gate;

class SearchService
{
    public function __construct(
        private readonly Database $db,
        private readonly Gate $gate
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{topics: array<int, array<string, mixed>>, users: array<int, array<string, mixed>>, total: int}
     */
    public function search(string $query, array $filters = [], int $limit = 25): array
    {
        $query = trim($query);

        if (mb_strlen($query) < 2) {
            return ['topics' => [], 'users' => [], 'total' => 0];
        }

        $topics = $this->searchTopics($query, $filters, $limit);
        $users = $this->searchUsers($query, 8);

        return ['topics' => $topics, 'users' => $users, 'total' => count($topics)];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function searchTopics(string $query, array $filters = [], int $limit = 25): array
    {
        $where = ['t.deleted_at IS NULL', 't.is_approved = 1', 't.is_private = 0', 'f.is_visible = 1'];
        $bindings = [];
        $useFulltext = mb_strlen($query) >= 3;

        if ($useFulltext) {
            $where[] = 'MATCH(t.title) AGAINST (? IN NATURAL LANGUAGE MODE)';
            $bindings[] = $query;
        } else {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $query) . '%';
            $where[] = '(t.title LIKE ? OR t.id IN (SELECT p.topic_id FROM posts p WHERE p.content_plain LIKE ? AND p.deleted_at IS NULL))';
            $bindings[] = $like;
            $bindings[] = $like;
        }

        $author = trim((string) ($filters['author'] ?? ''));

        if ($author !== '') {
            $where[] = 'u.username = ?';
            $bindings[] = $author;
        }

        $forumId = (int) ($filters['forum_id'] ?? 0);

        if ($forumId > 0) {
            $where[] = 't.forum_id = ?';
            $bindings[] = $forumId;
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));

        if ($dateFrom !== '' && strtotime($dateFrom) !== false) {
            $where[] = 't.created_at >= ?';
            $bindings[] = date('Y-m-d 00:00:00', strtotime($dateFrom));
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));

        if ($dateTo !== '' && strtotime($dateTo) !== false) {
            $where[] = 't.created_at <= ?';
            $bindings[] = date('Y-m-d 23:59:59', strtotime($dateTo));
        }

        if (!empty($filters['solved'])) {
            $where[] = 't.is_solved = 1';
        }

        if (!empty($filters['unanswered'])) {
            $where[] = 't.posts_count <= 1';
        }

        $tag = trim((string) ($filters['tag'] ?? ''));

        if ($tag !== '') {
            $where[] = 't.id IN (SELECT tt.topic_id FROM topic_tags tt JOIN tags tg ON tg.id = tt.tag_id WHERE tg.slug = ?)';
            $bindings[] = $tag;
        }

        $order = match ((string) ($filters['sort'] ?? 'relevance')) {
            'latest' => 't.last_post_at DESC',
            'replies' => 't.posts_count DESC',
            'views' => 't.views_count DESC',
            default => $useFulltext ? 'MATCH(t.title) AGAINST (? IN NATURAL LANGUAGE MODE) DESC, t.last_post_at DESC' : 't.last_post_at DESC',
        };

        if ($useFulltext && in_array(($filters['sort'] ?? 'relevance'), ['relevance', ''], true)) {
            $bindingsForOrder = array_merge($bindings, [$query]);
        } else {
            $bindingsForOrder = $bindings;
        }

        $rows = $this->db->select(
            'SELECT t.id, t.title, t.slug, t.posts_count, t.views_count, t.is_solved, t.last_post_at, t.created_at,
                    f.id AS forum_id, f.slug AS forum_slug, f.name AS forum_name, f.category_id,
                    u.username, u.display_name, u.avatar_path
             FROM topics t
             JOIN forums f ON f.id = t.forum_id
             LEFT JOIN users u ON u.id = t.user_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY ' . $order . '
             LIMIT ' . max(1, min(100, $limit * 2)),
            $bindingsForOrder
        );

        $visible = [];

        foreach ($rows as $row) {
            $context = ['forum_id' => (int) $row['forum_id'], 'category_id' => (int) $row['category_id']];
            $forum = $this->db->first('SELECT * FROM forums WHERE id = ?', [(int) $row['forum_id']]);

            if ($forum === null) {
                continue;
            }

            if ((int) $forum['is_private'] === 1 && !$this->gate->allows('forum.view', $context)) {
                continue;
            }

            $visible[] = $row;

            if (count($visible) >= $limit) {
                break;
            }
        }

        return $visible;
    }

    /** @return array<int, array<string, mixed>> */
    public function searchUsers(string $query, int $limit = 8): array
    {
        $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $query) . '%';

        return $this->db->select(
            'SELECT id, username, display_name, avatar_path, posts, reputation
             FROM users
             WHERE (username LIKE ? OR display_name LIKE ?) AND status = ? AND deleted_at IS NULL
             ORDER BY reputation DESC, username ASC
             LIMIT ' . max(1, min(30, $limit)),
            [$like, $like, 'active']
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function popularTags(int $limit = 12): array
    {
        return $this->db->select(
            'SELECT * FROM tags WHERE uses_count > 0 ORDER BY uses_count DESC, name ASC LIMIT ' . max(1, min(30, $limit))
        );
    }
}
