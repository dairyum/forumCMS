<?php

declare(strict_types=1);

namespace App\Controllers\Forum;

use App\Core\Controller;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Exceptions\TooManyRequestsException;
use App\Exceptions\ValidationException;
use App\Repositories\ForumRepository;
use App\Repositories\PostRepository;
use App\Repositories\TopicRepository;
use App\Services\TopicService;

class PostController extends Controller
{
    public function store(Request $request): Response
    {
        $user = $this->requireUser();
        $topic = $this->findTopicOrFail((int) $request->routeParam('id'));
        $forum = $this->container->make(ForumRepository::class)->find((int) $topic['forum_id']);

        if ($forum === null) {
            throw new NotFoundException();
        }

        if (!can('forum.reply', $this->forumContext($forum))) {
            throw new ForbiddenException();
        }

        if ((int) $forum['is_read_only'] === 1 || (int) $forum['is_archived'] === 1) {
            throw new ForbiddenException(__('forum.locked_message'));
        }

        $this->throttle('post.reply:' . (int) $user['id'], 12, 60);
        $validator = $this->container->make(\App\Core\Validator::class);

        if (!$validator->validate($request->all(), [
            'content' => 'required|string|min:2|max:100000',
            'parent_id' => 'nullable|integer',
        ])) {
            throw new ValidationException($validator->errors());
        }

        $data = array_merge($validator->validated(), [
            'content_format' => in_array($request->input('content_format'), ['html', 'markdown', 'bbcode'], true)
                ? (string) $request->input('content_format')
                : 'html',
        ]);

        $postId = $this->container->make(TopicService::class)->reply($topic, $user, $data, $request);
        $this->container->make(\App\Services\AttachmentService::class)->attachToPost($request, $postId, $user, $forum);
        $postCount = (int) $this->container->make(PostRepository::class)->countForTopic((int) $topic['id']);
        $page = max(1, (int) ceil($postCount / 15));
        $url = route('topic.show', ['id' => (int) $topic['id'], 'slug' => $topic['slug'], 'page' => $page]) . '#post-' . $postId;

        $this->container->make(Session::class)->flash('success', __('forum.reply_created'));

        if ($request->wantsJson()) {
            return $this->json(['ok' => true, 'post_id' => $postId, 'redirect' => $url], 201);
        }

        return $this->redirect($url);
    }

    public function update(Request $request): Response
    {
        $user = $this->requireUser();
        $post = $this->findPostOrFail((int) $request->routeParam('id'));
        $forum = $this->container->make(ForumRepository::class)->find((int) $post['forum_id']);

        if ($forum === null) {
            throw new NotFoundException();
        }

        $isOwner = (int) $post['user_id'] === (int) $user['id'];
        $allowed = ($isOwner && can('forum.edit_own', $this->forumContext($forum)))
            || can('forum.edit_any', $this->forumContext($forum))
            || can('moderation.approve', $this->forumContext($forum));

        if (!$allowed) {
            throw new ForbiddenException();
        }

        $validator = $this->container->make(\App\Core\Validator::class);

        if (!$validator->validate($request->all(), [
            'content' => 'required|string|min:2|max:100000',
            'edit_reason' => 'nullable|string|max:255',
        ])) {
            throw new ValidationException($validator->errors());
        }

        $data = array_merge($validator->validated(), [
            'content_format' => in_array($request->input('content_format'), ['html', 'markdown', 'bbcode'], true)
                ? (string) $request->input('content_format')
                : 'html',
        ]);

        $this->container->make(TopicService::class)->updatePost($post, $user, $data);
        $this->container->make(Session::class)->flash('success', __('forum.post_updated'));

        $url = route('topic.show', ['id' => (int) $post['topic_id'], 'slug' => $post['topic_slug']]) . '#post-' . (int) $post['id'];

        if ($request->wantsJson()) {
            return $this->json(['ok' => true, 'redirect' => $url]);
        }

        return $this->redirect($url);
    }

    public function destroy(Request $request): Response
    {
        $user = $this->requireUser();
        $post = $this->findPostOrFail((int) $request->routeParam('id'));
        $forum = $this->container->make(ForumRepository::class)->find((int) $post['forum_id']);

        if ($forum === null) {
            throw new NotFoundException();
        }

        $isOwner = (int) $post['user_id'] === (int) $user['id'];
        $allowed = ($isOwner && can('forum.delete_own', $this->forumContext($forum)))
            || can('forum.delete_any', $this->forumContext($forum))
            || can('moderation.delete_post', $this->forumContext($forum));

        if (!$allowed) {
            throw new ForbiddenException();
        }

        $this->container->make(TopicService::class)->softDeletePost($post, $user, (string) $request->input('reason', ''));
        $this->container->make(Session::class)->flash('success', __('forum.post_deleted'));

        if ($request->wantsJson()) {
            return $this->json(['ok' => true]);
        }

        return $this->redirect(route('topic.show', ['id' => (int) $post['topic_id'], 'slug' => $post['topic_slug']]));
    }

    /** @return array<string, mixed> */
    private function findTopicOrFail(int $topicId): array
    {
        $topic = $this->container->make(TopicRepository::class)->find($topicId);

        if ($topic === null) {
            throw new NotFoundException();
        }

        return $topic;
    }

    /** @return array<string, mixed> */
    private function findPostOrFail(int $postId): array
    {
        $post = $this->container->make(PostRepository::class)->find($postId);

        if ($post === null) {
            throw new NotFoundException();
        }

        return $post;
    }

    private function throttle(string $key, int $max, int $window): void
    {
        [$allowed, , $retryAfter] = $this->container->make(RateLimiter::class)->attempt($key, $max, $window);

        if (!$allowed) {
            throw new TooManyRequestsException(__('errors.too_many_requests'), $retryAfter);
        }
    }
}
