<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

class PostRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->first(
            'SELECT p.*, t.forum_id, t.user_id AS topic_user_id, t.title AS topic_title, t.slug AS topic_slug
             FROM posts p JOIN topics t ON t.id = p.topic_id
             WHERE p.id = ? AND p.deleted_at IS NULL
             LIMIT 1',
            [$id]
        );
    }

    /** @return array<string, mixed>|null */
    public function findWithDeleted(int $id): ?array
    {
        return $this->db->first('SELECT * FROM posts WHERE id = ? LIMIT 1', [$id]);
    }

    /** @return array<int, array<string, mixed>> */
    public function revisions(int $postId): array
    {
        return $this->db->select(
            'SELECT pr.*, u.username, u.display_name FROM post_revisions pr
             LEFT JOIN users u ON u.id = pr.user_id
             WHERE pr.post_id = ? ORDER BY pr.created_at DESC, pr.id DESC',
            [$postId]
        );
    }

    public function firstPostId(int $topicId): ?int
    {
        $id = $this->db->scalar(
            'SELECT id FROM posts WHERE topic_id = ? AND deleted_at IS NULL ORDER BY created_at ASC, id ASC LIMIT 1',
            [$topicId]
        );

        return $id === null ? null : (int) $id;
    }

    public function countForTopic(int $topicId): int
    {
        return (int) $this->db->scalar(
            'SELECT COUNT(*) FROM posts WHERE topic_id = ? AND deleted_at IS NULL',
            [$topicId]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function recentByUser(int $userId, int $limit = 20): array
    {
        return $this->db->select(
            'SELECT p.id, p.content, p.created_at, t.id AS topic_id, t.title, t.slug
             FROM posts p JOIN topics t ON t.id = p.topic_id
             WHERE p.user_id = ? AND p.deleted_at IS NULL AND p.is_approved = 1 AND t.deleted_at IS NULL
             ORDER BY p.created_at DESC
             LIMIT ' . max(1, min(50, $limit)),
            [$userId]
        );
    }
}
