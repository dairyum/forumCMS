<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Gate;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Repositories\ForumRepository;
use App\Repositories\TopicRepository;
use App\Services\SearchService;
use App\Services\TopicService;

class TopicApiController extends Controller
{
    public function index(Request $request): Response
    {
        $page = max(1, $request->integer('page', 1));
        $perPage = min(50, max(1, $request->integer('per_page', 20)));
        $q = trim((string) $request->query('q', ''));

        if ($q !== '') {
            $results = $this->container->make(SearchService::class)->searchTopics($q, [
                'sort' => (string) $request->query('sort', 'latest'),
            ], 100);

            return $this->json([
                'data' => $results,
                'meta' => ['query' => $q, 'total' => count($results), 'page' => 1, 'per_page' => count($results)],
            ]);
        }

        $db = $this->container->make(Database::class);
        $forumId = $request->integer('forum_id');
        $where = 't.deleted_at IS NULL AND t.is_approved = 1 AND t.is_private = 0 AND f.is_visible = 1';
        $bindings = [];

        if ($forumId > 0) {
            $where .= ' AND t.forum_id = ?';
            $bindings[] = $forumId;
        }

        $total = (int) $db->scalar(
            'SELECT COUNT(*) FROM topics t JOIN forums f ON f.id = t.forum_id WHERE ' . $where,
            $bindings
        );

        $rows = $db->select(
            'SELECT t.id, t.title, t.slug, t.posts_count, t.views_count, t.reactions_count, t.is_pinned,
                    t.is_solved, t.status, t.created_at, t.last_post_at,
                    f.id AS forum_id, f.name AS forum_name, f.slug AS forum_slug,
                    u.username, u.display_name, u.avatar_path
             FROM topics t
             JOIN forums f ON f.id = t.forum_id
             LEFT JOIN users u ON u.id = t.user_id
             WHERE ' . $where . '
             ORDER BY t.is_pinned DESC, t.last_post_at DESC
             LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage),
            $bindings
        );

        return $this->json([
            'data' => $rows,
            'meta' => ['total' => $total, 'page' => $page, 'per_page' => $perPage, 'last_page' => max(1, (int) ceil($total / $perPage))],
        ]);
    }

    public function show(Request $request): Response
    {
        $topic = $this->findVisibleTopic((int) $request->routeParam('id'));
        $db = $this->container->make(Database::class);

        $posts = $db->select(
            'SELECT p.id, p.content, p.created_at, p.edited_at, p.reactions_count, p.position,
                    u.username, u.display_name, u.avatar_path
             FROM posts p LEFT JOIN users u ON u.id = p.user_id
             WHERE p.topic_id = ? AND p.deleted_at IS NULL AND p.is_approved = 1
             ORDER BY p.created_at ASC
             LIMIT 20',
            [(int) $topic['id']]
        );

        return $this->json([
            'data' => [
                'topic' => $topic,
                'posts' => $posts,
            ],
        ]);
    }

    public function posts(Request $request): Response
    {
        $topic = $this->findVisibleTopic((int) $request->routeParam('id'));
        $page = max(1, $request->integer('page', 1));
        $perPage = min(50, max(1, $request->integer('per_page', 25)));
        $db = $this->container->make(Database::class);
        $total = (int) $db->scalar(
            'SELECT COUNT(*) FROM posts WHERE topic_id = ? AND deleted_at IS NULL AND is_approved = 1',
            [(int) $topic['id']]
        );
        $rows = $db->select(
            'SELECT p.id, p.content, p.created_at, p.edited_at, p.reactions_count, p.position,
                    u.username, u.display_name, u.avatar_path
             FROM posts p LEFT JOIN users u ON u.id = p.user_id
             WHERE p.topic_id = ? AND p.deleted_at IS NULL AND p.is_approved = 1
             ORDER BY p.created_at ASC
             LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage),
            [(int) $topic['id']]
        );

        return $this->json([
            'data' => $rows,
            'meta' => ['total' => $total, 'page' => $page, 'per_page' => $perPage, 'last_page' => max(1, (int) ceil($total / $perPage))],
        ]);
    }

    public function store(Request $request): Response
    {
        $user = $this->container->make(\App\Core\Auth::class)->user();

        if ($user === null) {
            return $this->json(['error' => 'Unauthenticated.', 'code' => 'authentication_required'], 401);
        }

        $input = $request->json() ?: $request->all();
        $forumId = (int) ($input['forum_id'] ?? 0);
        $forum = $this->container->make(ForumRepository::class)->find($forumId);

        if ($forum === null) {
            return $this->json(['error' => 'Forum not found.', 'code' => 'not_found'], 404);
        }

        if (!can('forum.create_topic', ['forum_id' => $forumId, 'category_id' => (int) $forum['category_id']])) {
            return $this->json(['error' => 'Forbidden.', 'code' => 'forbidden'], 403);
        }

        if ((int) $forum['is_read_only'] === 1) {
            return $this->json(['error' => 'Forum is read only.', 'code' => 'forbidden'], 403);
        }

        $validator = $this->container->make(\App\Core\Validator::class);

        if (!$validator->validate($input, [
            'title' => 'required|string|min:3|max:255',
            'content' => 'required|string|min:2|max:100000',
        ])) {
            return $this->json(['error' => 'Validation failed.', 'errors' => $validator->errors()], 422);
        }

        $data = [
            'title' => (string) $input['title'],
            'content' => (string) $input['content'],
            'content_format' => in_array(($input['content_format'] ?? 'html'), ['html', 'markdown', 'bbcode'], true) ? (string) $input['content_format'] : 'html',
            'tags' => (string) ($input['tags'] ?? ''),
        ];

        $result = $this->container->make(TopicService::class)->createTopic($forum, $user, $data, $request);
        $topic = $this->container->make(TopicRepository::class)->find($result['topic_id']);

        return $this->json([
            'data' => [
                'id' => $result['topic_id'],
                'title' => $topic['title'] ?? $data['title'],
                'slug' => $topic['slug'] ?? null,
                'url' => isset($topic['slug']) ? route('topic.show', ['id' => $result['topic_id'], 'slug' => $topic['slug']], true) : null,
            ],
        ], 201);
    }

    private function findVisibleTopic(int $id): array
    {
        $topic = $this->container->make(TopicRepository::class)->find($id);

        if ($topic === null) {
            throw new NotFoundException();
        }

        $forum = $this->container->make(ForumRepository::class)->find((int) $topic['forum_id']);

        if ($forum === null || !$this->container->make(ForumRepository::class)->canView($forum)) {
            throw new ForbiddenException();
        }

        return $topic;
    }
}
