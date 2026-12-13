<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\Paginator;
use App\Core\Request;

class TopicRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->first(
            'SELECT t.*, f.name AS forum_name, f.slug AS forum_slug, f.is_read_only, f.is_private AS forum_private,
                    f.category_id, c.name AS category_name, c.slug AS category_slug,
                    u.username, u.display_name, u.avatar_path, u.posts AS user_posts,
                    p.name AS prefix_name, p.color AS prefix_color,
                    sp.id AS solution_post_id, sp.user_id AS solution_user_id, su.username AS solution_username
             FROM topics t
             JOIN forums f ON f.id = t.forum_id
             JOIN categories c ON c.id = f.category_id
             LEFT JOIN users u ON u.id = t.user_id
             LEFT JOIN topic_prefixes p ON p.id = t.prefix_id
             LEFT JOIN posts sp ON sp.id = t.solved_post_id
             LEFT JOIN users su ON su.id = sp.user_id
             WHERE t.id = ? AND t.deleted_at IS NULL
             LIMIT 1',
            [$id]
        );
    }

    public function paginatePosts(int $topicId, Request $request, int $perPage = 15): array
    {
        $total = (int) $this->db->scalar(
            'SELECT COUNT(*) FROM posts WHERE topic_id = ? AND deleted_at IS NULL AND is_approved = 1',
            [$topicId]
        );

        $page = max(1, (int) $request->query('page', 1));
        $paginator = new Paginator($total, $perPage, $page, $request->path(), $request->query());

        $posts = $this->db->select(
            'SELECT p.*, u.username, u.display_name, u.avatar_path, u.role_id, u.reputation, u.xp, u.level,
                    u.posts AS user_posts, u.created_at AS user_joined, u.status AS user_status,
                    r.slug AS role_slug, r.name AS role_name, r.color AS role_color
             FROM posts p
             LEFT JOIN users u ON u.id = p.user_id
             LEFT JOIN roles r ON r.id = u.role_id
             WHERE p.topic_id = ? AND p.deleted_at IS NULL AND p.is_approved = 1
             ORDER BY p.created_at ASC, p.id ASC
             LIMIT ' . $paginator->perPage . ' OFFSET ' . $paginator->offset(),
            [$topicId]
        );

        $postIds = array_map(static fn (array $post): int => (int) $post['id'], $posts);

        if ($postIds !== []) {
            $reactionRows = $this->db->select(
                'SELECT pr.post_id, rt.slug, rt.name, rt.icon, rt.color, COUNT(*) AS total
                 FROM post_reactions pr
                 JOIN reaction_types rt ON rt.id = pr.reaction_type_id
                 WHERE pr.post_id IN (' . implode(',', array_map('intval', $postIds)) . ')
                 GROUP BY pr.post_id, rt.id
                 ORDER BY rt.position ASC'
            );

            $reactions = [];

            foreach ($reactionRows as $row) {
                $reactions[(int) $row['post_id']][] = $row;
            }

            $attachments = $this->db->select(
                'SELECT * FROM attachments
                 WHERE attachable_type = ? AND attachable_id IN (' . implode(',', array_map('intval', $postIds)) . ')
                 ORDER BY id ASC',
                ['post']
            );

            $attachmentMap = [];

            foreach ($attachments as $attachment) {
                $attachmentMap[(int) $attachment['attachable_id']][] = $attachment;
            }

            foreach ($posts as &$post) {
                $post['reactions'] = $reactions[(int) $post['id']] ?? [];
                $post['attachments'] = $attachmentMap[(int) $post['id']] ?? [];
            }

            unset($post);
        }

        return ['posts' => $posts, 'paginator' => $paginator];
    }

    /** @return array<int, array<string, mixed>> */
    public function tags(int $topicId): array
    {
        return $this->db->select(
            'SELECT tg.* FROM tags tg JOIN topic_tags tt ON tt.tag_id = tg.id WHERE tt.topic_id = ? ORDER BY tg.name',
            [$topicId]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function related(int $topicId, int $forumId, int $limit = 5): array
    {
        return $this->db->select(
            'SELECT t.id, t.title, t.slug, t.last_post_at, t.posts_count
             FROM topics t
             WHERE t.forum_id = ? AND t.id <> ? AND t.deleted_at IS NULL AND t.is_approved = 1
             ORDER BY t.last_post_at DESC
             LIMIT ' . max(1, min(20, $limit)),
            [$forumId, $topicId]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function prefixes(?int $forumId = null): array
    {
        return $this->db->select(
            'SELECT * FROM topic_prefixes WHERE forum_id IS NULL OR forum_id = ? ORDER BY position ASC, name ASC',
            [$forumId]
        );
    }

    public function incrementViews(int $topicId, Request $request): void
    {
        $session = app(\App\Core\Session::class);
        $seen = $session->get('__viewed_topics', []);

        if (!is_array($seen)) {
            $seen = [];
        }

        if (in_array($topicId, $seen, true)) {
            return;
        }

        $seen[] = $topicId;
        $session->put('__viewed_topics', array_slice($seen, -100));
        $this->db->execute('UPDATE topics SET views_count = views_count + 1 WHERE id = ?', [$topicId]);
    }

    public function markRead(int $userId, int $topicId, ?int $lastPostId = null): void
    {
        $this->db->execute(
            'INSERT INTO topic_reads (user_id, topic_id, last_read_post_id, last_read_at)
             VALUES (?, ?, ?, UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE last_read_post_id = VALUES(last_read_post_id), last_read_at = UTC_TIMESTAMP()',
            [$userId, $topicId, $lastPostId]
        );
    }

    public function isSubscribed(int $userId, int $topicId): bool
    {
        return (int) $this->db->scalar(
            'SELECT COUNT(*) FROM topic_subscriptions WHERE user_id = ? AND topic_id = ?',
            [$userId, $topicId]
        ) > 0;
    }

    public function isBookmarked(int $userId, int $topicId): bool
    {
        return (int) $this->db->scalar(
            'SELECT COUNT(*) FROM bookmarks WHERE user_id = ? AND content_type = ? AND content_id = ?',
            [$userId, 'topic', $topicId]
        ) > 0;
    }

    public function userReaction(int $userId, int $postId): ?string
    {
        $slug = $this->db->scalar(
            'SELECT rt.slug FROM post_reactions pr JOIN reaction_types rt ON rt.id = pr.reaction_type_id
             WHERE pr.user_id = ? AND pr.post_id = ?',
            [$userId, $postId]
        );

        return is_string($slug) ? $slug : null;
    }

    /** @return array<int, array<string, mixed>> */
    public function poll(int $topicId, ?int $userId): ?array
    {
        $poll = $this->db->first('SELECT * FROM polls WHERE topic_id = ? LIMIT 1', [$topicId]);

        if ($poll === null) {
            return null;
        }

        $options = $this->db->select('SELECT * FROM poll_options WHERE poll_id = ? ORDER BY position ASC, id ASC', [(int) $poll['id']]);
        $totalVotes = (int) $this->db->scalar('SELECT COUNT(*) FROM poll_votes WHERE poll_id = ?', [(int) $poll['id']]);
        $myVotes = [];

        if ($userId !== null) {
            $myVotes = array_map(
                static fn (array $row): int => (int) $row['option_id'],
                $this->db->select('SELECT option_id FROM poll_votes WHERE poll_id = ? AND user_id = ?', [(int) $poll['id'], $userId])
            );
        }

        $poll['options'] = $options;
        $poll['total_votes'] = $totalVotes;
        $poll['my_votes'] = $myVotes;

        return $poll;
    }

    public function unreadTopicsCount(int $userId): int
    {
        return (int) $this->db->scalar(
            'SELECT COUNT(*) FROM topics t
             LEFT JOIN topic_reads tr ON tr.topic_id = t.id AND tr.user_id = ?
             JOIN forums f ON f.id = t.forum_id
             WHERE t.deleted_at IS NULL AND t.is_approved = 1 AND (f.is_private = 0)
               AND (tr.last_read_at IS NULL OR t.last_post_at > tr.last_read_at)',
            [$userId]
        );
    }
}
