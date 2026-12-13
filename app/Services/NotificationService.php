<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Events;
use App\Core\Settings;

class NotificationService
{
    /** @var array<int, int>|null */
    private ?array $unreadCache = null;

    public function __construct(
        private readonly Database $db,
        private readonly Settings $settings,
        private readonly ?Events $events = null
    ) {
    }

    /**
     * @param array{user_id: int, type: string, title: string, body?: string, url?: string, icon?: string, actor_id?: int|null, object_type?: string, object_id?: int, group_key?: string} $data
     */
    public function create(array $data): ?int
    {
        $userId = (int) $data['user_id'];
        $actorId = isset($data['actor_id']) ? (int) $data['actor_id'] : null;

        if ($actorId !== null && $actorId === $userId) {
            return null;
        }

        if (!$this->wantsInApp($userId, (string) $data['type'])) {
            return null;
        }

        $groupKey = $data['group_key'] ?? null;

        if ($groupKey !== null) {
            $existing = $this->db->first(
                'SELECT id FROM notifications WHERE user_id = ? AND group_key = ? AND is_read = 0
                 ORDER BY id DESC LIMIT 1',
                [$userId, $groupKey]
            );

            if ($existing !== null) {
                $this->db->execute(
                    'UPDATE notifications SET title = ?, body = ?, url = ?, created_at = UTC_TIMESTAMP()
                     WHERE id = ?',
                    [$data['title'], $data['body'] ?? null, $data['url'] ?? null, (int) $existing['id']]
                );

                return (int) $existing['id'];
            }
        }

        $id = $this->db->insert('notifications', [
            'user_id' => $userId,
            'actor_id' => $actorId,
            'type' => (string) $data['type'],
            'title' => mb_substr((string) $data['title'], 0, 255),
            'body' => $data['body'] ?? null,
            'url' => $data['url'] ?? null,
            'icon' => $data['icon'] ?? null,
            'object_type' => $data['object_type'] ?? null,
            'object_id' => $data['object_id'] ?? null,
            'group_key' => $groupKey,
            'is_read' => 0,
            'created_at' => utc_now(),
        ]);

        if ($id > 0 && $this->wantsEmail($userId, (string) $data['type'])) {
            $this->queueEmail($id);
        }

        if ($id > 0) {
            $this->events?->dispatch('notification.created', [
                'notification_id' => $id,
                'user_id' => $userId,
                'type' => (string) $data['type'],
            ]);
        }

        return $id > 0 ? $id : null;
    }

    private function queueEmail(int $notificationId): void
    {
        try {
            if (is_file(storage_path('queue.disabled'))) {
                return;
            }

            $this->db->insert('jobs', [
                'queue' => 'mail',
                'payload' => json_encode([
                    'type' => 'notification_email',
                    'notification_id' => $notificationId,
                ], JSON_UNESCAPED_UNICODE),
                'attempts' => 0,
                'available_at' => utc_now(),
                'created_at' => utc_now(),
            ]);
        } catch (\Throwable) {
        }
    }

    public function unreadCount(?int $userId = null): int
    {
        $userId ??= user_id();

        if ($userId === null) {
            return 0;
        }

        if ($this->unreadCache === null) {
            $this->unreadCache = [];
        }

        if (!isset($this->unreadCache[$userId])) {
            $this->unreadCache[$userId] = (int) $this->db->scalar(
                'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0',
                [$userId]
            );
        }

        return $this->unreadCache[$userId];
    }

    public function markRead(int $notificationId, int $userId): bool
    {
        return $this->db->execute(
            'UPDATE notifications SET is_read = 1, read_at = UTC_TIMESTAMP() WHERE id = ? AND user_id = ?',
            [$notificationId, $userId]
        ) > 0;
    }

    public function markAllRead(int $userId): void
    {
        $this->db->execute(
            'UPDATE notifications SET is_read = 1, read_at = UTC_TIMESTAMP() WHERE user_id = ? AND is_read = 0',
            [$userId]
        );
        $this->unreadCache = null;
    }

    public function delete(int $notificationId, int $userId): bool
    {
        return $this->db->execute(
            'DELETE FROM notifications WHERE id = ? AND user_id = ?',
            [$notificationId, $userId]
        ) > 0;
    }

    /**
     * Notifies topic and forum subscribers about a new reply, plus mentioned
     * members and the quoted author. Returns the number of notifications.
     */
    public function notifyReply(array $topic, array $post, array $actor): int
    {
        $recipients = $this->db->select(
            'SELECT user_id FROM topic_subscriptions WHERE topic_id = ?',
            [(int) $topic['id']]
        );

        if ((int) $topic['posts_count'] <= 1) {
            $forumRecipients = $this->db->select(
                'SELECT user_id FROM forum_subscriptions WHERE forum_id = ?',
                [(int) $topic['forum_id']]
            );
            $recipients = array_merge($recipients, $forumRecipients);
        }

        $exclude = [(int) $actor['id']];

        if (!empty($post['parent_id'])) {
            $parentAuthor = $this->db->scalar(
                'SELECT user_id FROM posts WHERE id = ? LIMIT 1',
                [(int) $post['parent_id']]
            );

            if ($parentAuthor !== null) {
                $this->create([
                    'user_id' => (int) $parentAuthor,
                    'actor_id' => (int) $actor['id'],
                    'type' => 'quote',
                    'title' => __('community.notifications.quote', [
                        'actor' => $actor['display_name'] ?? $actor['username'],
                        'topic' => $topic['title'],
                    ]),
                    'url' => route('topic.show', ['id' => (int) $topic['id'], 'slug' => $topic['slug']]) . '#post-' . (int) $post['id'],
                    'object_type' => 'post',
                    'object_id' => (int) $post['id'],
                    'icon' => 'quote',
                    'group_key' => 'quote:' . $post['id'],
                ]);
            }
        }

        $count = 0;
        $notified = [];

        foreach ($recipients as $recipient) {
            $userId = (int) $recipient['user_id'];

            if (in_array($userId, $exclude, true) || isset($notified[$userId])) {
                continue;
            }

            if ($this->isBlocked($userId, (int) $actor['id'])) {
                continue;
            }

            $this->create([
                'user_id' => $userId,
                'actor_id' => (int) $actor['id'],
                'type' => 'reply',
                'title' => __('community.notifications.new_reply', [
                    'actor' => $actor['display_name'] ?? $actor['username'],
                    'topic' => $topic['title'],
                ]),
                'body' => mb_substr((string) ($post['content_plain'] ?? ''), 0, 180),
                'url' => route('topic.show', ['id' => (int) $topic['id'], 'slug' => $topic['slug']]) . '#post-' . (int) $post['id'],
                'object_type' => 'post',
                'object_id' => (int) $post['id'],
                'icon' => 'message',
                'group_key' => 'topic:' . $topic['id'],
            ]);

            $notified[$userId] = true;
            $count++;
        }

        $count += $this->notifyMentions((string) ($post['content_plain'] ?? ''), $topic, $post, $actor);

        return $count;
    }

    public function notifyMentions(string $plainText, array $topic, array $post, array $actor): int
    {
        if (!preg_match_all('/@([a-zA-Z0-9_.-]{3,30})/', $plainText, $matches)) {
            return 0;
        }

        $usernames = array_values(array_unique($matches[1]));
        $usernames = array_slice($usernames, 0, 10);
        $count = 0;

        foreach ($usernames as $username) {
            $mentioned = $this->db->first(
                'SELECT id, username FROM users WHERE username = ? AND status = ? AND deleted_at IS NULL',
                [$username, 'active']
            );

            if ($mentioned === null || (int) $mentioned['id'] === (int) $actor['id']) {
                continue;
            }

            if ($this->isBlocked((int) $mentioned['id'], (int) $actor['id'])) {
                continue;
            }

            $this->create([
                'user_id' => (int) $mentioned['id'],
                'actor_id' => (int) $actor['id'],
                'type' => 'mention',
                'title' => __('community.notifications.mention', [
                    'actor' => $actor['display_name'] ?? $actor['username'],
                    'topic' => $topic['title'],
                ]),
                'url' => route('topic.show', ['id' => (int) $topic['id'], 'slug' => $topic['slug']]) . '#post-' . (int) $post['id'],
                'object_type' => 'post',
                'object_id' => (int) $post['id'],
                'icon' => 'bell',
                'group_key' => 'mention:' . $post['id'],
            ]);

            $count++;
        }

        return $count;
    }

    public function notifyReaction(array $post, array $topic, array $actor, string $reactionName): void
    {
        $authorId = (int) ($post['user_id'] ?? 0);

        if ($authorId <= 0 || $authorId === (int) $actor['id']) {
            return;
        }

        $this->create([
            'user_id' => $authorId,
            'actor_id' => (int) $actor['id'],
            'type' => 'reaction',
            'title' => __('community.notifications.reaction', ['actor' => $actor['display_name'] ?? $actor['username']]),
            'body' => $reactionName,
            'url' => route('topic.show', ['id' => (int) $topic['id'], 'slug' => $topic['slug']]) . '#post-' . (int) $post['id'],
            'object_type' => 'post',
            'object_id' => (int) $post['id'],
            'icon' => 'heart',
            'group_key' => 'reaction:' . $post['id'] . ':' . $actor['id'],
        ]);
    }

    private function wantsInApp(int $userId, string $type): bool
    {
        $preference = $this->db->first(
            'SELECT in_app FROM notification_preferences WHERE user_id = ? AND type = ?',
            [$userId, $type]
        );

        return $preference === null || (int) $preference['in_app'] === 1;
    }

    private function wantsEmail(int $userId, string $type): bool
    {
        $preference = $this->db->first(
            'SELECT email FROM notification_preferences WHERE user_id = ? AND type = ?',
            [$userId, $type]
        );

        if ($preference !== null) {
            return (int) $preference['email'] === 1;
        }

        $preferences = $this->db->scalar('SELECT notifications FROM user_preferences WHERE user_id = ?', [$userId]);

        if (is_string($preferences) && $preferences !== '') {
            $decoded = json_decode($preferences, true);

            if (is_array($decoded) && array_key_exists('email', $decoded)) {
                return (bool) $decoded['email'];
            }
        }

        return $this->settings->bool('notifications.default_email', true);
    }

    private function isBlocked(int $userId, int $actorId): bool
    {
        return (int) $this->db->scalar(
            'SELECT COUNT(*) FROM user_blocks WHERE blocker_id = ? AND blocked_id = ?',
            [$userId, $actorId]
        ) > 0;
    }
}
