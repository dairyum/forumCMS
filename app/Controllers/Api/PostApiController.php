<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Repositories\ForumRepository;
use App\Repositories\PostRepository;
use App\Repositories\TopicRepository;
use App\Services\ReactionService;
use App\Services\TopicService;

class PostApiController extends Controller
{
    public function show(Request $request): Response
    {
        $post = $this->container->make(PostRepository::class)->find((int) $request->routeParam('id'));

        if ($post === null) {
            throw new NotFoundException();
        }

        $forum = $this->container->make(ForumRepository::class)->find((int) $post['forum_id']);

        if ($forum === null || !$this->container->make(ForumRepository::class)->canView($forum)) {
            throw new ForbiddenException();
        }

        $db = $this->container->make(Database::class);

        return $this->json([
            'data' => [
                'id' => (int) $post['id'],
                'topic_id' => (int) $post['topic_id'],
                'content' => $post['content'],
                'created_at' => $post['created_at'],
                'edited_at' => $post['edited_at'],
                'reactions_count' => (int) $post['reactions_count'],
                'reactions' => $this->container->make(ReactionService::class)->counts((int) $post['id']),
            ],
        ]);
    }

    public function store(Request $request): Response
    {
        $user = $this->container->make(\App\Core\Auth::class)->user();

        if ($user === null) {
            return $this->json(['error' => 'Unauthenticated.', 'code' => 'authentication_required'], 401);
        }

        $topic = $this->container->make(TopicRepository::class)->find((int) $request->routeParam('id'));

        if ($topic === null) {
            throw new NotFoundException();
        }

        $forum = $this->container->make(ForumRepository::class)->find((int) $topic['forum_id']);

        if ($forum === null) {
            throw new NotFoundException();
        }

        if (!can('forum.reply', ['forum_id' => (int) $forum['id'], 'category_id' => (int) $forum['category_id']])) {
            return $this->json(['error' => 'Forbidden.', 'code' => 'forbidden'], 403);
        }

        if ((int) $forum['is_read_only'] === 1 || $topic['status'] !== 'open') {
            return $this->json(['error' => 'Topic is locked.', 'code' => 'forbidden'], 403);
        }

        $input = $request->json() ?: $request->all();
        $validator = $this->container->make(\App\Core\Validator::class);

        if (!$validator->validate($input, ['content' => 'required|string|min:2|max:100000'])) {
            return $this->json(['error' => 'Validation failed.', 'errors' => $validator->errors()], 422);
        }

        $postId = $this->container->make(TopicService::class)->reply($topic, $user, [
            'content' => (string) $input['content'],
            'content_format' => in_array(($input['content_format'] ?? 'html'), ['html', 'markdown', 'bbcode'], true) ? (string) $input['content_format'] : 'html',
            'parent_id' => (int) ($input['parent_id'] ?? 0) ?: null,
        ], $request);

        return $this->json(['data' => ['id' => $postId, 'topic_id' => (int) $topic['id']]], 201);
    }

    public function react(Request $request): Response
    {
        $user = $this->container->make(\App\Core\Auth::class)->user();

        if ($user === null) {
            return $this->json(['error' => 'Unauthenticated.', 'code' => 'authentication_required'], 401);
        }

        $post = $this->container->make(PostRepository::class)->find((int) $request->routeParam('id'));

        if ($post === null) {
            throw new NotFoundException();
        }

        if (!can('forum.react', ['forum_id' => (int) $post['forum_id']])) {
            return $this->json(['error' => 'Forbidden.', 'code' => 'forbidden'], 403);
        }

        $input = $request->json() ?: $request->all();
        $result = $this->container->make(ReactionService::class)->toggle(
            (int) $post['id'],
            $user,
            (string) ($input['reaction'] ?? 'like')
        );

        return $this->json(['data' => $result]);
    }
}
