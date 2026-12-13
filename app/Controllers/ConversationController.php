<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Gate;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Repositories\UserRepository;
use App\Services\NotificationService;
use App\Services\Sanitizer;

class ConversationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->requireUser();
        $this->assertEnabled();
        $db = $this->container->make(Database::class);

        $conversations = $db->select(
            'SELECT c.*, cm.is_muted, cm.is_archived,
                (SELECT COUNT(*) FROM conversation_members cm2 WHERE cm2.conversation_id = c.id AND cm2.left_at IS NULL) AS members_count,
                (SELECT content FROM conversation_messages m WHERE m.conversation_id = c.id AND m.deleted_at IS NULL ORDER BY m.id DESC LIMIT 1) AS last_message,
                (SELECT COUNT(*) FROM conversation_messages m WHERE m.conversation_id = c.id AND m.deleted_at IS NULL
                    AND m.user_id <> ? AND m.created_at > COALESCE(cm.last_read_at, \'1970-01-01\')) AS unread_count
             FROM conversations c
             JOIN conversation_members cm ON cm.conversation_id = c.id AND cm.user_id = ? AND cm.left_at IS NULL
             WHERE cm.is_archived = 0
             ORDER BY COALESCE(c.last_message_at, c.created_at) DESC
             LIMIT 100',
            [(int) $user['id'], (int) $user['id']]
        );

        return $this->view('conversations.index', [
            'title' => __('community.conversations.title'),
            'conversations' => $conversations,
            'activePage' => 'messages',
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $this->requireUser();
        $this->assertEnabled();

        return $this->view('conversations.create', [
            'title' => __('community.conversations.new'),
            'recipient' => (string) $request->query('to', ''),
            'canGroup' => can('conversation.group'),
            'activePage' => 'messages',
        ]);
    }

    public function store(Request $request): Response
    {
        $user = $this->requireUser();
        $this->assertEnabled();
        $validator = $this->container->make(\App\Core\Validator::class);

        if (!$validator->validate($request->all(), [
            'subject' => 'required|string|min:2|max:255',
            'recipients' => 'required|string|max:500',
            'message' => 'required|string|min:1|max:20000',
        ])) {
            throw new ValidationException($validator->errors());
        }

        $usernames = array_values(array_unique(array_filter(array_map('trim', explode(',', (string) $request->input('recipients'))))));
        $repositories = $this->container->make(UserRepository::class);
        $recipients = [];

        foreach ($usernames as $username) {
            $recipient = $repositories->findByUsername($username);

            if ($recipient === null || (int) $recipient['id'] === (int) $user['id']) {
                continue;
            }

            $recipients[(int) $recipient['id']] = $recipient;
        }

        if ($recipients === []) {
            throw new ValidationException(['recipients' => [__('community.conversations.recipients_error')]]);
        }

        if (count($recipients) > 1 && !can('conversation.group')) {
            throw new ForbiddenException();
        }

        $db = $this->container->make(Database::class);
        $sanitizer = $this->container->make(Sanitizer::class);
        $content = $sanitizer->render((string) $request->input('message'), 'html');

        $conversationId = $db->transaction(function () use ($user, $recipients, $request, $content, $db): int {
            $conversationId = $db->insert('conversations', [
                'creator_id' => (int) $user['id'],
                'title' => mb_substr((string) $request->input('subject'), 0, 255),
                'is_group' => count($recipients) > 1 ? 1 : 0,
                'created_at' => utc_now(),
            ]);

            $db->execute(
                'INSERT INTO conversation_members (conversation_id, user_id, role, joined_at) VALUES (?, ?, ?, ?)',
                [$conversationId, (int) $user['id'], 'owner', utc_now()]
            );

            foreach ($recipients as $recipient) {
                $db->execute(
                    'INSERT INTO conversation_members (conversation_id, user_id, role, joined_at) VALUES (?, ?, ?, ?)',
                    [$conversationId, (int) $recipient['id'], 'member', utc_now()]
                );
            }

            $messageId = $db->insert('conversation_messages', [
                'conversation_id' => $conversationId,
                'user_id' => (int) $user['id'],
                'content' => $content,
                'created_at' => utc_now(),
            ]);

            $db->execute(
                'UPDATE conversations SET last_message_id = ?, last_message_at = UTC_TIMESTAMP() WHERE id = ?',
                [$messageId, $conversationId]
            );

            return $conversationId;
        });

        $notifications = $this->container->make(NotificationService::class);

        foreach ($recipients as $recipient) {
            $notifications->create([
                'user_id' => (int) $recipient['id'],
                'actor_id' => (int) $user['id'],
                'type' => 'message',
                'title' => __('community.notifications.message', ['actor' => $user['display_name'] ?: $user['username']]),
                'body' => mb_substr(strip_tags($content), 0, 160),
                'url' => route('conversations.show', ['id' => $conversationId]),
                'icon' => 'mail',
                'object_type' => 'conversation',
                'object_id' => $conversationId,
            ]);
        }

        $this->container->make(Session::class)->flash('success', __('community.conversations.sent'));

        return $this->redirect(route('conversations.show', ['id' => $conversationId]));
    }

    public function show(Request $request): Response
    {
        $user = $this->requireUser();
        $this->assertEnabled();
        $conversationId = (int) $request->routeParam('id');
        $db = $this->container->make(Database::class);
        $membership = $this->membership($conversationId, (int) $user['id']);

        $conversation = $db->first('SELECT * FROM conversations WHERE id = ?', [$conversationId]);

        if ($conversation === null) {
            throw new NotFoundException();
        }

        $total = (int) $db->scalar(
            'SELECT COUNT(*) FROM conversation_messages WHERE conversation_id = ? AND deleted_at IS NULL',
            [$conversationId]
        );
        $paginator = Paginator::fromRequest($request, $total, 30);

        $messages = $db->select(
            'SELECT m.*, u.username, u.display_name, u.avatar_path, r.color AS role_color
             FROM conversation_messages m
             LEFT JOIN users u ON u.id = m.user_id
             LEFT JOIN roles r ON r.id = u.role_id
             WHERE m.conversation_id = ? AND m.deleted_at IS NULL
             ORDER BY m.created_at ASC, m.id ASC
             LIMIT ' . $paginator->perPage . ' OFFSET ' . $paginator->offset(),
            [$conversationId]
        );

        $members = $db->select(
            'SELECT u.id, u.username, u.display_name, u.avatar_path, cm.role
             FROM conversation_members cm JOIN users u ON u.id = cm.user_id
             WHERE cm.conversation_id = ? AND cm.left_at IS NULL ORDER BY cm.role DESC, u.username ASC',
            [$conversationId]
        );

        $db->execute('UPDATE conversation_members SET last_read_at = UTC_TIMESTAMP() WHERE conversation_id = ? AND user_id = ?', [
            $conversationId,
            (int) $user['id'],
        ]);

        return $this->view('conversations.show', [
            'title' => $conversation['title'] ?: __('community.conversations.title'),
            'conversation' => $conversation,
            'messages' => $messages,
            'members' => $members,
            'paginator' => $paginator,
            'membership' => $membership,
            'activePage' => 'messages',
        ]);
    }

    public function reply(Request $request): Response
    {
        $user = $this->requireUser();
        $this->assertEnabled();
        $conversationId = (int) $request->routeParam('id');
        $membership = $this->membership($conversationId, (int) $user['id']);
        $db = $this->container->make(Database::class);
        $content = $this->container->make(Sanitizer::class)->render((string) $request->input('message'), 'html');

        if (mb_strlen(trim(strip_tags($content))) < 1) {
            if ($request->wantsJson()) {
                return $this->json(['ok' => false, 'message' => __('community.conversations.empty_message')], 422);
            }

            $this->container->make(Session::class)->flash('error', __('community.conversations.empty_message'));

            return $this->back($request);
        }

        [$allowed, , $retryAfter] = $this->container->make(\App\Core\RateLimiter::class)->attempt('dm:' . (int) $user['id'], 30, 60);

        if (!$allowed) {
            throw new \App\Exceptions\TooManyRequestsException(__('errors.too_many_requests'), $retryAfter);
        }

        $messageId = $db->transaction(function () use ($conversationId, $user, $content, $db): int {
            $messageId = $db->insert('conversation_messages', [
                'conversation_id' => $conversationId,
                'user_id' => (int) $user['id'],
                'content' => $content,
                'created_at' => utc_now(),
            ]);

            $db->execute(
                'UPDATE conversations SET last_message_id = ?, last_message_at = UTC_TIMESTAMP() WHERE id = ?',
                [$messageId, $conversationId]
            );

            return $messageId;
        });

        $members = $db->select(
            'SELECT user_id FROM conversation_members WHERE conversation_id = ? AND user_id <> ? AND left_at IS NULL',
            [$conversationId, (int) $user['id']]
        );

        $notifications = $this->container->make(NotificationService::class);

        foreach ($members as $member) {
            $notifications->create([
                'user_id' => (int) $member['user_id'],
                'actor_id' => (int) $user['id'],
                'type' => 'message',
                'title' => __('community.notifications.message', ['actor' => $user['display_name'] ?: $user['username']]),
                'body' => mb_substr(strip_tags($content), 0, 160),
                'url' => route('conversations.show', ['id' => $conversationId]),
                'icon' => 'mail',
                'object_type' => 'conversation',
                'object_id' => $conversationId,
            ]);
        }

        if ($request->wantsJson()) {
            return $this->json(['ok' => true, 'message_id' => $messageId, 'html' => $content]);
        }

        return $this->redirect(route('conversations.show', ['id' => $conversationId]));
    }

    public function leave(Request $request): Response
    {
        $user = $this->requireUser();
        $conversationId = (int) $request->routeParam('id');
        $this->membership($conversationId, (int) $user['id']);

        $this->container->make(Database::class)->execute(
            'UPDATE conversation_members SET left_at = UTC_TIMESTAMP() WHERE conversation_id = ? AND user_id = ?',
            [$conversationId, (int) $user['id']]
        );

        $this->container->make(Session::class)->flash('success', __('community.conversations.left'));

        return $this->redirect(route('conversations.index'));
    }

    private function membership(int $conversationId, int $userId): array
    {
        $membership = $this->container->make(Database::class)->first(
            'SELECT * FROM conversation_members WHERE conversation_id = ? AND user_id = ? AND left_at IS NULL',
            [$conversationId, $userId]
        );

        if ($membership === null) {
            throw new ForbiddenException();
        }

        return $membership;
    }

    private function assertEnabled(): void
    {
        if (!setting('features.private_messages', true) || !can('conversation.use')) {
            throw new ForbiddenException();
        }
    }
}
