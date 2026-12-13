<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Events;
use App\Exceptions\NotFoundException;

class ReactionService
{
    public function __construct(
        private readonly Database $db,
        private readonly NotificationService $notifications,
        private readonly ?Events $events = null
    ) {
    }

    /**
     * @return array{active: string|null, counts: array<int, array<string, mixed>>, total: int}
     */
    public function toggle(int $postId, array $user, string $reactionSlug): array
    {
        $post = $this->db->first(
            'SELECT p.*, t.id AS topic_id, t.slug AS topic_slug, t.title AS topic_title
             FROM posts p JOIN topics t ON t.id = p.topic_id
             WHERE p.id = ? AND p.deleted_at IS NULL LIMIT 1',
            [$postId]
        );

        if ($post === null) {
            throw new NotFoundException();
        }

        $reaction = $this->db->first('SELECT * FROM reaction_types WHERE slug = ? AND is_active = 1', [$reactionSlug]);

        if ($reaction === null) {
            throw new NotFoundException();
        }

        $existing = $this->db->first(
            'SELECT pr.*, rt.points AS old_points FROM post_reactions pr
             JOIN reaction_types rt ON rt.id = pr.reaction_type_id
             WHERE pr.post_id = ? AND pr.user_id = ?',
            [$postId, (int) $user['id']]
        );

        $oldPoints = $existing !== null ? (int) $existing['old_points'] : 0;
        $active = null;

        if ($existing !== null && (int) $existing['reaction_type_id'] === (int) $reaction['id']) {
            $this->db->execute('DELETE FROM post_reactions WHERE id = ?', [(int) $existing['id']]);
            $active = null;
        } elseif ($existing !== null) {
            $this->db->execute(
                'UPDATE post_reactions SET reaction_type_id = ?, created_at = UTC_TIMESTAMP() WHERE id = ?',
                [(int) $reaction['id'], (int) $existing['id']]
            );
            $active = (string) $reaction['slug'];
        } else {
            $this->db->execute(
                'INSERT INTO post_reactions (post_id, user_id, reaction_type_id, created_at)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE reaction_type_id = VALUES(reaction_type_id)',
                [$postId, (int) $user['id'], (int) $reaction['id'], utc_now()]
            );
            $active = (string) $reaction['slug'];
        }

        $newCount = (int) $this->db->scalar('SELECT COUNT(*) FROM post_reactions WHERE post_id = ?', [$postId]);

        $this->db->execute('UPDATE posts SET reactions_count = ? WHERE id = ?', [$newCount, $postId]);
        $this->db->execute(
            'UPDATE topics SET reactions_count = (SELECT COUNT(*) FROM post_reactions pr JOIN posts p ON p.id = pr.post_id WHERE p.topic_id = ? AND p.deleted_at IS NULL) WHERE id = ?',
            [(int) $post['topic_id'], (int) $post['topic_id']]
        );

        if ((int) $post['user_id'] !== (int) $user['id']) {
            $newPoints = $active !== null ? (int) $reaction['points'] : 0;
            $delta = $newPoints - $oldPoints;

            if ($delta !== 0) {
                $this->db->transaction(function () use ($post, $delta, $reaction): void {
                    $this->db->execute(
                        'UPDATE users SET reputation = reputation + ? WHERE id = ?',
                        [$delta, (int) $post['user_id']]
                    );
                    $this->db->insert('reputation_logs', [
                        'user_id' => (int) $post['user_id'],
                        'points' => $delta,
                        'reason' => 'reaction:' . $reaction['slug'],
                        'object_type' => 'post',
                        'object_id' => (int) $post['id'],
                        'created_at' => utc_now(),
                    ]);
                });
            }
        }

        if ($active !== null) {
            $topic = [
                'id' => (int) $post['topic_id'],
                'slug' => (string) $post['topic_slug'],
                'title' => (string) $post['topic_title'],
            ];
            $this->notifications->notifyReaction($post, $topic, $user, (string) $reaction['name']);

            $this->events?->dispatch('reaction.created', [
                'post_id' => $postId,
                'user_id' => (int) $user['id'],
                'reaction' => (string) $reaction['slug'],
                'active' => $active,
            ]);
        }

        return [
            'active' => $active,
            'counts' => $this->counts($postId),
            'total' => $newCount,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public function counts(int $postId): array
    {
        return $this->db->select(
            'SELECT rt.slug, rt.name, rt.icon, rt.color, COUNT(pr.id) AS total
             FROM reaction_types rt
             LEFT JOIN post_reactions pr ON pr.reaction_type_id = rt.id AND pr.post_id = ?
             WHERE rt.is_active = 1
             GROUP BY rt.id
             HAVING total > 0
             ORDER BY rt.position ASC',
            [$postId]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function users(int $postId, int $limit = 25): array
    {
        return $this->db->select(
            'SELECT u.id, u.username, u.display_name, u.avatar_path, rt.slug AS reaction_slug, rt.icon
             FROM post_reactions pr
             JOIN users u ON u.id = pr.user_id
             JOIN reaction_types rt ON rt.id = pr.reaction_type_id
             WHERE pr.post_id = ?
             ORDER BY pr.created_at DESC
             LIMIT ' . max(1, min(100, $limit)),
            [$postId]
        );
    }
}
