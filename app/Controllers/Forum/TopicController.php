<?php

declare(strict_types=1);

namespace App\Controllers\Forum;

use App\Core\Controller;
use App\Core\Database;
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
use App\Services\Sanitizer;
use App\Services\TopicService;
use App\Services\Totp;

class TopicController extends Controller
{
    public function show(Request $request): Response
    {
        $topicRepository = $this->container->make(TopicRepository::class);
        $forumRepository = $this->container->make(ForumRepository::class);
        $topic = $topicRepository->find((int) $request->routeParam('id'));

        if ($topic === null) {
            throw new NotFoundException();
        }

        $forum = $forumRepository->find((int) $topic['forum_id']);

        if ($forum === null || !$forumRepository->canView($forum)) {
            throw new ForbiddenException();
        }

        $user = $this->user();
        $isModerator = $user !== null && can('moderation.approve', $this->forumContext($forum));

        if ((int) $topic['is_approved'] !== 1 && !$isModerator && (int) ($user['id'] ?? 0) !== (int) $topic['user_id']) {
            throw new NotFoundException();
        }

        if ((int) $topic['is_private'] === 1 && !$isModerator && (int) ($user['id'] ?? 0) !== (int) $topic['user_id']) {
            throw new ForbiddenException();
        }

        $topicRepository->incrementViews((int) $topic['id'], $request);
        $postsData = $topicRepository->paginatePosts((int) $topic['id'], $request, 15);
        $userId = isset($user['id']) ? (int) $user['id'] : null;

        $reactions = [];

        if ($userId !== null && $postsData['posts'] !== []) {
            $postIds = array_map(static fn (array $post): int => (int) $post['id'], $postsData['posts']);
            $rows = $this->container->make(Database::class)->select(
                'SELECT pr.post_id, rt.slug FROM post_reactions pr JOIN reaction_types rt ON rt.id = pr.reaction_type_id
                 WHERE pr.user_id = ? AND pr.post_id IN (' . implode(',', array_map('intval', $postIds)) . ')',
                [$userId]
            );

            foreach ($rows as $row) {
                $reactions[(int) $row['post_id']] = (string) $row['slug'];
            }
        }

        if ($userId !== null) {
            $topicRepository->markRead($userId, (int) $topic['id'], (int) ($postsData['posts'][count($postsData['posts']) - 1]['id'] ?? 0));
        }

        $tags = $topicRepository->tags((int) $topic['id']);
        $related = $topicRepository->related((int) $topic['id'], (int) $topic['forum_id']);
        $poll = $topicRepository->poll((int) $topic['id'], $userId);
        $reactionTypes = $this->container->make(Database::class)->select(
            'SELECT * FROM reaction_types WHERE is_active = 1 ORDER BY position ASC'
        );

        $isOwner = $userId !== null && (int) $topic['user_id'] === $userId;
        $canEdit = $userId !== null && (
            ($isOwner && can('forum.edit_own', $this->forumContext($forum)))
            || can('forum.edit_any', $this->forumContext($forum))
            || $isModerator
        );
        $categoryContext = [
            'forum_id' => (int) $topic['forum_id'],
            'category_id' => (int) ($topic['category_id'] ?? 0),
        ];

        foreach ($postsData['posts'] as &$post) {
            $postOwner = $userId !== null && (int) ($post['user_id'] ?? 0) === $userId;
            $post['is_solution'] = (int) $topic['is_solved'] === 1 && (int) ($topic['solution_post_id'] ?? 0) === (int) $post['id'];
            $post['can_edit'] = $userId !== null && (
                ($postOwner && can('forum.edit_own', $categoryContext))
                || can('forum.edit_any', $categoryContext)
                || $isModerator
            );
            $post['can_delete'] = $userId !== null && (
                ($postOwner && can('forum.delete_own', $categoryContext))
                || can('forum.delete_any', $categoryContext)
                || can('moderation.delete_post', $categoryContext)
            );
            $post['my_reaction'] = $reactions[(int) $post['id']] ?? null;
        }
        unset($post);

        $pollClosed = $poll !== null && $poll['closes_at'] !== null
            && strtotime((string) $poll['closes_at'] . ' UTC') < time();
        $hasVoted = $poll !== null && !empty($poll['my_votes']);
        $showResults = $poll !== null && (
            $pollClosed || $hasVoted || (int) $poll['show_results_before_vote'] === 1 || $user === null
        );
        $canVote = $poll !== null && $user !== null && !$pollClosed
            && (!$hasVoted || (int) $poll['allow_vote_change'] === 1)
            && can('forum.vote', $categoryContext);

        return $this->view('topic.show', [
            'title' => $topic['title'],
            'metaDescription' => mb_substr(strip_tags((string) ($postsData['posts'][0]['content'] ?? '')), 0, 160),
            'topic' => $topic,
            'forum' => $forum,
            'posts' => $postsData['posts'],
            'paginator' => $postsData['paginator'],
            'tags' => $tags,
            'related' => $related,
            'poll' => $poll,
            'pollClosed' => $pollClosed,
            'hasVoted' => $hasVoted,
            'showResults' => $showResults,
            'canVote' => $canVote,
            'reactionTypes' => $reactionTypes,
            'myReactions' => $reactions,
            'canEdit' => $canEdit,
            'canReply' => $user !== null && $topic['status'] === 'open' && !(int) $forum['is_read_only'] && can('forum.reply', $this->forumContext($forum)),
            'canModerate' => $isModerator,
            'isSubscribed' => $userId !== null && $topicRepository->isSubscribed($userId, (int) $topic['id']),
            'isBookmarked' => $userId !== null && $topicRepository->isBookmarked($userId, (int) $topic['id']),
            'activeChannel' => $topic['forum_slug'],
            'activePage' => 'forums',
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $this->requireUser();
        $forum = $this->findForumOrFail((string) $request->routeParam('slug'));

        if (!can('forum.create_topic', $this->forumContext($forum))) {
            throw new ForbiddenException();
        }

        if ($this->container->make(ForumRepository::class)->find((int) $forum['id'])['is_read_only'] ?? false) {
            throw new ForbiddenException(__('forum.read_only'));
        }

        return $this->view('topic.form', [
            'title' => __('forum.create_topic'),
            'forum' => $forum,
            'topic' => null,
            'posts' => [],
            'prefixes' => $this->container->make(TopicRepository::class)->prefixes((int) $forum['id']),
            'canPostPoll' => can('forum.create_poll', $this->forumContext($forum)),
            'activeChannel' => $forum['slug'],
            'activePage' => 'forums',
        ]);
    }

    public function store(Request $request): Response
    {
        $user = $this->requireUser();
        $forum = $this->findForumOrFail((string) $request->routeParam('slug'));

        if (!can('forum.create_topic', $this->forumContext($forum))) {
            throw new ForbiddenException();
        }

        if ((int) $forum['is_read_only'] === 1) {
            throw new ForbiddenException(__('forum.read_only'));
        }

        $this->throttle('topic.create:' . (int) $user['id'], 5, 300);
        $data = $this->validateTopicPayload($request);
        $result = $this->container->make(TopicService::class)->createTopic($forum, $user, $data, $request);
        $this->container->make(\App\Services\AttachmentService::class)->attachToPost($request, $result['post_id'], $user, $forum);

        $topic = $this->container->make(TopicRepository::class)->find($result['topic_id']);

        if ($topic !== null && (int) $topic['is_approved'] !== 1) {
            $this->container->make(Session::class)->flash('status', __('forum.awaiting_approval'));
        } else {
            $this->container->make(Session::class)->flash('success', __('forum.topic_created'));
        }

        if ($request->wantsJson()) {
            return $this->json([
                'ok' => true,
                'redirect' => route('topic.show', ['id' => $result['topic_id'], 'slug' => $topic['slug'] ?? 'topic']),
            ], 201);
        }

        return $this->redirect(route('topic.show', [
            'id' => $result['topic_id'],
            'slug' => $topic['slug'] ?? 'topic',
        ]));
    }

    public function edit(Request $request): Response
    {
        $user = $this->requireUser();
        $topic = $this->findTopicOrFail((int) $request->routeParam('id'));
        $this->assertCanEditTopic($topic, $user);
        $postRepository = $this->container->make(PostRepository::class);
        $firstPostId = $postRepository->firstPostId((int) $topic['id']);
        $firstPost = $firstPostId !== null ? $postRepository->find($firstPostId) : null;

        return $this->view('topic.form', [
            'title' => __('forum.edit_topic'),
            'forum' => $this->container->make(ForumRepository::class)->find((int) $topic['forum_id']),
            'topic' => $topic,
            'posts' => $firstPost !== null ? [$firstPost] : [],
            'prefixes' => $this->container->make(TopicRepository::class)->prefixes((int) $topic['forum_id']),
            'tags' => $this->container->make(TopicRepository::class)->tags((int) $topic['id']),
            'canPostPoll' => false,
            'editing' => true,
            'activeChannel' => $topic['forum_slug'],
            'activePage' => 'forums',
        ]);
    }

    public function update(Request $request): Response
    {
        $user = $this->requireUser();
        $topic = $this->findTopicOrFail((int) $request->routeParam('id'));
        $this->assertCanEditTopic($topic, $user);

        $data = $this->validateTopicPayload($request, true);
        $postRepository = $this->container->make(PostRepository::class);
        $firstPostId = $postRepository->firstPostId((int) $topic['id']);
        $firstPost = $firstPostId !== null ? $postRepository->find($firstPostId) : null;

        $this->container->make(TopicService::class)->updateTopic($topic, $user, $data, $firstPost);
        $this->container->make(Session::class)->flash('success', __('forum.topic_updated'));

        return $this->redirect(route('topic.show', ['id' => (int) $topic['id'], 'slug' => str_slug((string) $data['title']) . '-' . (int) $topic['id']]));
    }

    public function destroy(Request $request): Response
    {
        $user = $this->requireUser();
        $topic = $this->findTopicOrFail((int) $request->routeParam('id'));
        $forum = $this->container->make(ForumRepository::class)->find((int) $topic['forum_id']);

        if ($forum === null) {
            throw new NotFoundException();
        }

        $isOwner = (int) $topic['user_id'] === (int) $user['id'];
        $allowed = ($isOwner && can('forum.delete_own', $this->forumContext($forum)))
            || can('forum.delete_any', $this->forumContext($forum))
            || can('moderation.delete_post', $this->forumContext($forum));

        if (!$allowed) {
            throw new ForbiddenException();
        }

        $this->container->make(TopicService::class)->softDeleteTopic($topic, $user, (string) $request->input('reason', ''));
        $this->container->make(Session::class)->flash('success', __('forum.topic_deleted'));

        return $this->redirect(route('forum.show', ['slug' => $topic['forum_slug']]));
    }

    public function subscribe(Request $request): Response
    {
        $user = $this->requireUser();
        $topic = $this->findTopicOrFail((int) $request->routeParam('id'));
        $subscribed = $this->container->make(TopicService::class)->toggleSubscription((int) $user['id'], (int) $topic['id']);
        $message = $subscribed ? __('forum.subscribed') : __('forum.unsubscribed');

        if ($request->wantsJson()) {
            return $this->json(['ok' => true, 'subscribed' => $subscribed, 'message' => $message]);
        }

        $this->container->make(Session::class)->flash('success', $message);

        return $this->back($request, route('topic.show', ['id' => (int) $topic['id'], 'slug' => $topic['slug']]));
    }

    public function bookmark(Request $request): Response
    {
        $user = $this->requireUser();
        $topic = $this->findTopicOrFail((int) $request->routeParam('id'));
        $bookmarked = $this->container->make(TopicService::class)->toggleBookmark((int) $user['id'], (int) $topic['id']);
        $message = $bookmarked ? __('forum.bookmarked') : __('forum.unbookmarked');

        if ($request->wantsJson()) {
            return $this->json(['ok' => true, 'bookmarked' => $bookmarked, 'message' => $message]);
        }

        $this->container->make(Session::class)->flash('success', $message);

        return $this->back($request);
    }

    public function solve(Request $request): Response
    {
        $user = $this->requireUser();
        $topic = $this->findTopicOrFail((int) $request->routeParam('id'));
        $postId = $request->integer('post_id');

        if ($postId <= 0) {
            throw new ValidationException(['post_id' => [__('validation.required', ['attribute' => 'post_id'])]]);
        }

        $this->container->make(TopicService::class)->acceptAnswer($topic, $postId, $user);
        $this->container->make(Session::class)->flash('success', __('forum.marked_solved'));

        return $this->back($request);
    }

    public function vote(Request $request): Response
    {
        $user = $this->requireUser();
        $topic = $this->findTopicOrFail((int) $request->routeParam('id'));

        if (!can('forum.vote', ['forum_id' => (int) $topic['forum_id'], 'category_id' => (int) $topic['category_id']])) {
            throw new ForbiddenException();
        }

        $options = $request->input('options', $request->input('option', []));
        $options = is_array($options) ? $options : [$options];
        $this->container->make(TopicService::class)->vote($topic, $user, array_map('intval', $options));

        if ($request->wantsJson()) {
            return $this->json(['ok' => true]);
        }

        return $this->back($request);
    }

    public function markRead(Request $request): Response
    {
        $user = $this->requireUser();
        $topic = $this->findTopicOrFail((int) $request->routeParam('id'));
        $this->container->make(TopicRepository::class)->markRead((int) $user['id'], (int) $topic['id']);

        if ($request->wantsJson()) {
            return $this->json(['ok' => true]);
        }

        return $this->back($request);
    }

    /** @return array<string, mixed> */
    private function findForumOrFail(string $slug): array
    {
        $forum = $this->container->make(ForumRepository::class)->findBySlug($slug);

        if ($forum === null) {
            throw new NotFoundException();
        }

        if (!$this->container->make(ForumRepository::class)->canView($forum)) {
            throw new ForbiddenException();
        }

        return $forum;
    }

    /** @return array<string, mixed> */
    private function findTopicOrFail(int $id): array
    {
        $topic = $this->container->make(TopicRepository::class)->find($id);

        if ($topic === null) {
            throw new NotFoundException();
        }

        return $topic;
    }

    private function assertCanEditTopic(array $topic, array $user): void
    {
        $forum = $this->container->make(ForumRepository::class)->find((int) $topic['forum_id']);

        if ($forum === null) {
            throw new NotFoundException();
        }

        $isOwner = (int) $topic['user_id'] === (int) $user['id'];
        $allowed = ($isOwner && can('forum.edit_own', $this->forumContext($forum)))
            || can('forum.edit_any', $this->forumContext($forum))
            || can('moderation.approve', $this->forumContext($forum));

        if (!$allowed) {
            throw new ForbiddenException();
        }
    }

    /** @return array<string, mixed> */
    private function validateTopicPayload(Request $request, bool $editing = false): array
    {
        $validator = $this->container->make(\App\Core\Validator::class);
        $rules = [
            'title' => 'required|string|min:3|max:255',
            'content' => 'required|string|min:2|max:100000',
            'prefix_id' => 'nullable|integer|exists:topic_prefixes,id',
            'tags' => 'nullable|string|max:300',
            'poll_question' => 'nullable|string|max:255',
            'poll_options' => 'nullable|string|max:2000',
        ];

        if (!$validator->validate($request->all(), $rules)) {
            throw new ValidationException($validator->errors());
        }

        return array_merge($validator->validated(), [
            'content_format' => in_array($request->input('content_format'), ['html', 'markdown', 'bbcode'], true)
                ? (string) $request->input('content_format')
                : 'html',
            'poll_multiple' => $request->boolean('poll_multiple'),
            'poll_anonymous' => $request->boolean('poll_anonymous'),
            'poll_results_before' => $request->boolean('poll_results_before'),
            'poll_allow_change' => $request->boolean('poll_allow_change'),
            'poll_closes_at' => $request->string('poll_closes_at'),
            'type' => $request->string('type', 'normal'),
        ]);
    }

    private function throttle(string $key, int $max, int $window): void
    {
        [$allowed, , $retryAfter] = $this->container->make(RateLimiter::class)->attempt($key, $max, $window);

        if (!$allowed) {
            throw new TooManyRequestsException(__('errors.too_many_requests'), $retryAfter);
        }
    }
}
