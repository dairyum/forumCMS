<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Events;
use App\Core\Request;
use App\Core\Settings;
use App\Core\Str;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;

class TopicService
{
    public function __construct(
        private readonly Database $db,
        private readonly Sanitizer $sanitizer,
        private readonly NotificationService $notifications,
        private readonly Events $events,
        private readonly Settings $settings
    ) {
    }

    /**
     * @param array<string, mixed> $forum
     * @param array<string, mixed> $user
     * @param array<string, mixed> $data
     * @return array{topic_id: int, post_id: int}
     */
    public function createTopic(array $forum, array $user, array $data, Request $request): array
    {
        $this->assertCanPost($user);

        $title = trim((string) ($data['title'] ?? ''));
        $content = (string) ($data['content'] ?? '');
        $format = (string) ($data['content_format'] ?? 'html');
        $sanitized = $this->sanitizer->render($content, $format);

        if (mb_strlen($title) < 3 || mb_strlen($title) > 255) {
            throw new ValidationException(['title' => [__('validation.min.string', ['attribute' => 'title', 'min' => 3])]]);
        }

        if (mb_strlen($this->sanitizer->cleanText($sanitized)) < 2) {
            throw new ValidationException(['content' => [__('forum.content_required')]]);
        }

        $requiresApproval = (int) ($forum['require_approval'] ?? 0) === 1 && !can('moderation.approve', ['forum_id' => (int) $forum['id']]);
        $now = utc_now();

        $this->events->dispatch('topic.before_create', [
            'forum_id' => (int) $forum['id'],
            'user_id' => (int) $user['id'],
            'title' => $title,
        ]);

        $topicId = $this->db->transaction(function () use ($forum, $user, $title, $sanitized, $requiresApproval, $now, $data, $request): int {
            $topicId = $this->db->insert('topics', [
                'forum_id' => (int) $forum['id'],
                'user_id' => (int) $user['id'],
                'title' => $title,
                'slug' => 'pending',
                'prefix_id' => !empty($data['prefix_id']) ? (int) $data['prefix_id'] : null,
                'type' => in_array(($data['type'] ?? ''), ['normal', 'sticky', 'announcement'], true) ? (string) $data['type'] : 'normal',
                'status' => 'open',
                'is_approved' => $requiresApproval ? 0 : 1,
                'is_private' => 0,
                'posts_count' => 1,
                'participants_count' => 1,
                'last_post_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->db->execute(
                'UPDATE topics SET slug = ? WHERE id = ?',
                [Str::slug($title) . '-' . $topicId, $topicId]
            );

            $postId = $this->db->insert('posts', [
                'topic_id' => $topicId,
                'user_id' => (int) $user['id'],
                'content' => $sanitized,
                'content_plain' => $this->sanitizer->cleanText($sanitized),
                'is_approved' => $requiresApproval ? 0 : 1,
                'position' => 1,
                'ip_address' => $request->ip(),
                'created_at' => $now,
            ]);

            $this->db->execute(
                'UPDATE topics SET first_post_id = ?, last_post_id = ? WHERE id = ?',
                [$postId, $postId, $topicId]
            );

            $this->db->execute(
                'UPDATE forums SET topics_count = topics_count + 1, posts_count = posts_count + 1,
                    last_topic_id = ?, last_post_id = ?, last_post_at = ? WHERE id = ?',
                [$topicId, $postId, $now, (int) $forum['id']]
            );

            $this->db->execute('UPDATE users SET topics = topics + 1, posts = posts + 1 WHERE id = ?', [(int) $user['id']]);

            $this->syncTags($topicId, (string) ($data['tags'] ?? ''));
            $this->createPoll($topicId, $data);

            return $topicId;
        });

        $topic = $this->db->first('SELECT * FROM topics WHERE id = ?', [$topicId]);
        $post = $this->db->first('SELECT * FROM posts WHERE topic_id = ? ORDER BY id ASC LIMIT 1', [$topicId]);

        if ($topic !== null && $post !== null && !$requiresApproval) {
            $this->notifications->notifyMentions((string) $post['content_plain'], $topic, $post, $user);
        }

        $this->events->dispatch('topic.created', ['topic_id' => $topicId, 'user_id' => (int) $user['id']]);

        if ((int) ($post['id'] ?? 0) > 0) {
            return ['topic_id' => $topicId, 'post_id' => (int) $post['id']];
        }

        throw new \RuntimeException('Topic creation failed.');
    }

    /**
     * @param array<string, mixed> $topic
     * @param array<string, mixed> $user
     * @param array<string, mixed> $data
     */
    public function reply(array $topic, array $user, array $data, Request $request): int
    {
        $this->assertCanPost($user);

        if (($topic['status'] ?? '') !== 'open') {
            throw new ForbiddenException(__('forum.locked_message'));
        }

        if ((int) ($topic['is_approved'] ?? 0) !== 1) {
            throw new ForbiddenException(__('errors.forbidden'));
        }

        $sanitized = $this->sanitizer->render((string) ($data['content'] ?? ''), (string) ($data['content_format'] ?? 'html'));
        $plain = $this->sanitizer->cleanText($sanitized);

        if (mb_strlen($plain) < 2) {
            throw new ValidationException(['content' => [__('forum.content_required')]]);
        }

        $parentId = null;

        if (!empty($data['parent_id'])) {
            $parent = $this->db->first(
                'SELECT id FROM posts WHERE id = ? AND topic_id = ? AND deleted_at IS NULL',
                [(int) $data['parent_id'], (int) $topic['id']]
            );

            if ($parent !== null) {
                $parentId = (int) $parent['id'];
            }
        }

        $requiresApproval = (int) ($topic['is_approved'] ?? 1) === 0;
        $now = utc_now();

        $this->events->dispatch('post.before_create', [
            'topic_id' => (int) $topic['id'],
            'user_id' => (int) $user['id'],
            'parent_id' => $parentId,
        ]);

        $postId = $this->db->transaction(function () use ($topic, $user, $sanitized, $plain, $parentId, $request, $now): int {
            $position = (int) $this->db->scalar(
                'SELECT COALESCE(MAX(position), 0) + 1 FROM posts WHERE topic_id = ?',
                [(int) $topic['id']]
            );

            $postId = $this->db->insert('posts', [
                'topic_id' => (int) $topic['id'],
                'user_id' => (int) $user['id'],
                'parent_id' => $parentId,
                'content' => $sanitized,
                'content_plain' => $plain,
                'is_approved' => 1,
                'position' => $position,
                'ip_address' => $request->ip(),
                'created_at' => $now,
            ]);

            $this->db->execute(
                'UPDATE topics SET posts_count = posts_count + 1, last_post_id = ?, last_post_at = ?,
                    participants_count = (SELECT COUNT(DISTINCT user_id) FROM posts WHERE topic_id = ? AND deleted_at IS NULL),
                    status = IF(status = \'solved\', \'open\', status)
                 WHERE id = ?',
                [$postId, $now, (int) $topic['id'], (int) $topic['id']]
            );

            $this->db->execute(
                'UPDATE forums SET posts_count = posts_count + 1, last_topic_id = ?, last_post_id = ?, last_post_at = ? WHERE id = ?',
                [(int) $topic['id'], $postId, $now, (int) $topic['forum_id']]
            );

            $this->db->execute('UPDATE users SET posts = posts + 1 WHERE id = ?', [(int) $user['id']]);

            return $postId;
        });

        $post = $this->db->first('SELECT * FROM posts WHERE id = ?', [$postId]);
        $topicRow = $this->db->first('SELECT * FROM topics WHERE id = ?', [(int) $topic['id']]);

        if ($post !== null && $topicRow !== null) {
            $this->notifications->notifyReply($topicRow, $post, $user);
            $this->db->execute(
                'INSERT INTO topic_subscriptions (user_id, topic_id, notify, created_at)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE notify = VALUES(notify)',
                [(int) $user['id'], (int) $topic['id'], 'email', $now]
            );
            $this->db->execute('UPDATE users SET last_seen_at = UTC_TIMESTAMP() WHERE id = ?', [(int) $user['id']]);
        }

        $this->events->dispatch('post.created', ['post_id' => $postId, 'topic_id' => (int) $topic['id']]);

        return $postId;
    }

    /**
     * @param array<string, mixed> $post
     * @param array<string, mixed> $user
     * @param array<string, mixed> $data
     */
    public function updatePost(array $post, array $user, array $data): void
    {
        $sanitized = $this->sanitizer->render((string) ($data['content'] ?? ''), (string) ($data['content_format'] ?? 'html'));

        if (mb_strlen($this->sanitizer->cleanText($sanitized)) < 2) {
            throw new ValidationException(['content' => [__('forum.content_required')]]);
        }

        $this->db->transaction(function () use ($post, $user, $sanitized, $data): void {
            $this->db->insert('post_revisions', [
                'post_id' => (int) $post['id'],
                'user_id' => (int) $user['id'],
                'content' => (string) $post['content'],
                'edit_reason' => isset($data['edit_reason']) ? mb_substr((string) $data['edit_reason'], 0, 255) : null,
                'created_at' => utc_now(),
            ]);

            $this->db->execute(
                'UPDATE posts SET content = ?, content_plain = ?, edit_count = edit_count + 1,
                    edited_at = UTC_TIMESTAMP(), last_edit_user_id = ?, edit_reason = ? WHERE id = ?',
                [
                    $sanitized,
                    $this->sanitizer->cleanText($sanitized),
                    (int) $user['id'],
                    isset($data['edit_reason']) ? mb_substr((string) $data['edit_reason'], 0, 255) : null,
                    (int) $post['id'],
                ]
            );
        });

        $this->events->dispatch('post.updated', ['post_id' => (int) $post['id']]);
    }

    public function updateTopic(array $topic, array $user, array $data, ?array $firstPost): void
    {
        $title = trim((string) ($data['title'] ?? $topic['title']));

        if (mb_strlen($title) < 3 || mb_strlen($title) > 255) {
            throw new ValidationException(['title' => [__('validation.min.string', ['attribute' => 'title', 'min' => 3])]]);
        }

        $this->db->execute(
            'UPDATE topics SET title = ?, slug = ?, prefix_id = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?',
            [
                $title,
                Str::slug($title) . '-' . (int) $topic['id'],
                !empty($data['prefix_id']) ? (int) $data['prefix_id'] : null,
                (int) $topic['id'],
            ]
        );

        if (!empty($data['tags']) || isset($data['tags'])) {
            $this->syncTags((int) $topic['id'], (string) ($data['tags'] ?? ''));
        }

        if ($firstPost !== null && trim((string) ($data['content'] ?? '')) !== '') {
            $this->updatePost($firstPost, $user, $data);
        }

        $this->db->execute(
            'UPDATE topics SET slug = ? WHERE id = ?',
            [Str::slug($title) . '-' . (int) $topic['id'], (int) $topic['id']]
        );
    }

    public function softDeletePost(array $post, array $user, string $reason = ''): void
    {
        $this->db->transaction(function () use ($post, $user, $reason): void {
            $this->db->execute(
                'UPDATE posts SET deleted_at = UTC_TIMESTAMP(), deleted_by = ? WHERE id = ?',
                [(int) $user['id'], (int) $post['id']]
            );

            $this->db->execute(
                'UPDATE topics SET posts_count = GREATEST(posts_count - 1, 1) WHERE id = ?',
                [(int) $post['topic_id']]
            );

            $this->db->execute(
                'UPDATE forums SET posts_count = GREATEST(posts_count - 1, 0) WHERE id = ?',
                [(int) $post['forum_id']]
            );

            $this->db->execute('UPDATE users SET posts = GREATEST(posts - 1, 0) WHERE id = ?', [(int) $post['user_id']]);

            $this->db->insert('moderation_logs', [
                'moderator_id' => (int) $user['id'],
                'action' => 'post.delete',
                'object_type' => 'post',
                'object_id' => (int) $post['id'],
                'notes' => $reason !== '' ? mb_substr($reason, 0, 500) : null,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'created_at' => utc_now(),
            ]);
        });

        $this->events->dispatch('post.deleted', ['post_id' => (int) $post['id']]);
    }

    public function softDeleteTopic(array $topic, array $user, string $reason = ''): void
    {
        $this->db->transaction(function () use ($topic, $user, $reason): void {
            $this->db->execute(
                'UPDATE topics SET deleted_at = UTC_TIMESTAMP(), deleted_by = ?, delete_reason = ? WHERE id = ?',
                [(int) $user['id'], $reason !== '' ? mb_substr($reason, 0, 255) : null, (int) $topic['id']]
            );

            $this->db->execute(
                'UPDATE posts SET deleted_at = UTC_TIMESTAMP(), deleted_by = ? WHERE topic_id = ? AND deleted_at IS NULL',
                [(int) $user['id'], (int) $topic['id']]
            );

            $this->db->execute(
                'UPDATE forums SET topics_count = GREATEST(topics_count - 1, 0),
                    posts_count = GREATEST(posts_count - ?, 0) WHERE id = ?',
                [(int) $topic['posts_count'], (int) $topic['forum_id']]
            );

            $this->db->execute(
                'UPDATE users SET topics = GREATEST(topics - 1, 0), posts = GREATEST(posts - ?, 0) WHERE id = ?',
                [(int) $topic['posts_count'], (int) $topic['user_id']]
            );

            $this->db->insert('moderation_logs', [
                'moderator_id' => (int) $user['id'],
                'action' => 'topic.delete',
                'object_type' => 'topic',
                'object_id' => (int) $topic['id'],
                'notes' => $reason !== '' ? mb_substr($reason, 0, 500) : null,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'created_at' => utc_now(),
            ]);
        });

        $this->events->dispatch('topic.deleted', ['topic_id' => (int) $topic['id']]);
    }

    public function acceptAnswer(array $topic, int $postId, array $user): bool
    {
        $post = $this->db->first(
            'SELECT * FROM posts WHERE id = ? AND topic_id = ? AND deleted_at IS NULL',
            [$postId, (int) $topic['id']]
        );

        if ($post === null) {
            throw new NotFoundException();
        }

        $isOwner = (int) $topic['user_id'] === (int) $user['id'];
        $canModerate = can('moderation.approve', ['forum_id' => (int) $topic['forum_id']]);

        if (!$isOwner && !$canModerate) {
            throw new ForbiddenException();
        }

        $this->db->execute(
            'UPDATE topics SET solved_post_id = ?, is_solved = 1, status = ? WHERE id = ?',
            [$postId, 'solved', (int) $topic['id']]
        );

        $this->notifications->create([
            'user_id' => (int) $post['user_id'],
            'actor_id' => (int) $user['id'],
            'type' => 'solution',
            'title' => __('forum.accepted_answer'),
            'url' => route('topic.show', ['id' => (int) $topic['id'], 'slug' => $topic['slug']]),
            'object_type' => 'post',
            'object_id' => $postId,
            'icon' => 'check',
        ]);

        $this->awardReputation((int) $post['user_id'], 10, 'solution', 'post', $postId);

        return true;
    }

    public function toggleSubscription(int $userId, int $topicId): bool
    {
        $exists = (int) $this->db->scalar(
            'SELECT COUNT(*) FROM topic_subscriptions WHERE user_id = ? AND topic_id = ?',
            [$userId, $topicId]
        ) > 0;

        if ($exists) {
            $this->db->execute('DELETE FROM topic_subscriptions WHERE user_id = ? AND topic_id = ?', [$userId, $topicId]);

            return false;
        }

        $this->db->execute(
            'INSERT INTO topic_subscriptions (user_id, topic_id, notify, created_at) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE notify = VALUES(notify)',
            [$userId, $topicId, 'email', utc_now()]
        );

        return true;
    }

    public function toggleBookmark(int $userId, int $topicId): bool
    {
        $exists = (int) $this->db->scalar(
            'SELECT COUNT(*) FROM bookmarks WHERE user_id = ? AND content_type = ? AND content_id = ?',
            [$userId, 'topic', $topicId]
        ) > 0;

        if ($exists) {
            $this->db->execute(
                'DELETE FROM bookmarks WHERE user_id = ? AND content_type = ? AND content_id = ?',
                [$userId, 'topic', $topicId]
            );

            return false;
        }

        $this->db->execute(
            'INSERT INTO bookmarks (user_id, content_type, content_id, created_at) VALUES (?, ?, ?, ?)',
            [$userId, 'topic', $topicId, utc_now()]
        );

        return true;
    }

    public function vote(array $topic, array $user, array $optionIds): void
    {
        $poll = $this->db->first('SELECT * FROM polls WHERE topic_id = ?', [(int) $topic['id']]);

        if ($poll === null) {
            throw new NotFoundException();
        }

        if ($poll['closes_at'] !== null && strtotime((string) $poll['closes_at'] . ' UTC') < time()) {
            throw new ForbiddenException(__('forum.poll_closed'));
        }

        $existing = $this->db->first(
            'SELECT id FROM poll_votes WHERE poll_id = ? AND user_id = ? LIMIT 1',
            [(int) $poll['id'], (int) $user['id']]
        );

        if ($existing !== null && (int) $poll['allow_vote_change'] !== 1) {
            throw new ForbiddenException(__('forum.poll_already_voted'));
        }

        $valid = $this->db->select(
            'SELECT id FROM poll_options WHERE poll_id = ?',
            [(int) $poll['id']]
        );

        $validIds = array_map(static fn (array $row): int => (int) $row['id'], $valid);
        $optionIds = array_values(array_unique(array_map('intval', $optionIds)));

        if (count($optionIds) === 0 || count($optionIds) > max(1, (int) $poll['max_choices'])) {
            throw new ValidationException(['vote' => [__('forum.invalid_vote')]]);
        }

        foreach ($optionIds as $optionId) {
            if (!in_array($optionId, $validIds, true)) {
                throw new ValidationException(['vote' => [__('forum.invalid_vote')]]);
            }
        }

        $this->db->transaction(function () use ($poll, $user, $optionIds): void {
            $previous = $this->db->select(
                'SELECT option_id FROM poll_votes WHERE poll_id = ? AND user_id = ?',
                [(int) $poll['id'], (int) $user['id']]
            );

            foreach ($previous as $row) {
                $this->db->execute(
                    'UPDATE poll_options SET votes_count = GREATEST(votes_count - 1, 0) WHERE id = ?',
                    [(int) $row['option_id']]
                );
            }

            $this->db->execute(
                'DELETE FROM poll_votes WHERE poll_id = ? AND user_id = ?',
                [(int) $poll['id'], (int) $user['id']]
            );

            foreach ($optionIds as $optionId) {
                $this->db->execute(
                    'INSERT INTO poll_votes (poll_id, option_id, user_id, created_at) VALUES (?, ?, ?, ?)',
                    [(int) $poll['id'], $optionId, (int) $user['id'], utc_now()]
                );
                $this->db->execute(
                    'UPDATE poll_options SET votes_count = votes_count + 1 WHERE id = ?',
                    [$optionId]
                );
            }
        });
    }

    private function syncTags(int $topicId, string $tags): void
    {
        $this->db->execute('DELETE FROM topic_tags WHERE topic_id = ?', [$topicId]);
        $names = array_filter(array_map('trim', explode(',', $tags)));

        foreach (array_slice($names, 0, 5) as $name) {
            $name = mb_substr($name, 0, 60);

            if ($name === '') {
                continue;
            }

            $slug = Str::slug($name);

            if ($slug === '' || $slug === 'item') {
                continue;
            }

            $existing = $this->db->first('SELECT id FROM tags WHERE slug = ?', [$slug]);

            if ($existing === null) {
                $tagId = $this->db->insert('tags', [
                    'name' => $name,
                    'slug' => $slug,
                    'uses_count' => 0,
                    'created_at' => utc_now(),
                ]);
            } else {
                $tagId = (int) $existing['id'];
            }

            $this->db->execute(
                'INSERT IGNORE INTO topic_tags (topic_id, tag_id) VALUES (?, ?)',
                [$topicId, (int) $tagId]
            );
            $this->db->execute(
                'UPDATE tags SET uses_count = (SELECT COUNT(*) FROM topic_tags WHERE tag_id = ?) WHERE id = ?',
                [(int) $tagId, (int) $tagId]
            );
        }
    }

    private function createPoll(int $topicId, array $data): void
    {
        $question = trim((string) ($data['poll_question'] ?? ''));
        $options = array_values(array_filter(array_map('trim', explode("\n", (string) ($data['poll_options'] ?? '')))));

        if ($question === '' || count($options) < 2) {
            return;
        }

        $isMultiple = !empty($data['poll_multiple']);
        $maxChoices = $isMultiple ? min(count($options), max(2, (int) ($data['poll_max_choices'] ?? count($options)))) : 1;

        $pollId = $this->db->insert('polls', [
            'topic_id' => $topicId,
            'question' => mb_substr($question, 0, 255),
            'is_multiple' => $isMultiple ? 1 : 0,
            'is_anonymous' => !empty($data['poll_anonymous']) ? 1 : 0,
            'show_results_before_vote' => !empty($data['poll_results_before']) ? 1 : 0,
            'allow_vote_change' => !empty($data['poll_allow_change']) ? 1 : 0,
            'max_choices' => $maxChoices,
            'closes_at' => !empty($data['poll_closes_at']) ? date('Y-m-d H:i:s', strtotime((string) $data['poll_closes_at'])) : null,
            'created_at' => utc_now(),
        ]);

        foreach (array_slice($options, 0, 20) as $position => $label) {
            $this->db->insert('poll_options', [
                'poll_id' => $pollId,
                'label' => mb_substr($label, 0, 255),
                'position' => $position,
                'votes_count' => 0,
            ]);
        }
    }

    private function assertCanPost(array $user): void
    {
        if ((string) ($user['status'] ?? '') !== 'active') {
            throw new ForbiddenException(__('auth.account_suspended'));
        }

        if ($this->settings->bool('site.email_verification', true) && empty($user['email_verified_at'])) {
            throw new ForbiddenException(__('auth.verify_prompt'));
        }
    }

    public function awardReputation(int $userId, int $points, string $reason, ?string $objectType = null, ?int $objectId = null): void
    {
        if ($points === 0) {
            return;
        }

        $this->db->transaction(function () use ($userId, $points, $reason, $objectType, $objectId): void {
            $this->db->execute('UPDATE users SET reputation = reputation + ? WHERE id = ?', [$points, $userId]);
            $this->db->insert('reputation_logs', [
                'user_id' => $userId,
                'points' => $points,
                'reason' => $reason,
                'object_type' => $objectType,
                'object_id' => $objectId,
                'created_at' => utc_now(),
            ]);
        });
    }
}
