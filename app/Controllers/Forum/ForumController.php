<?php

declare(strict_types=1);

namespace App\Controllers\Forum;

use App\Core\Controller;
use App\Core\Gate;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Repositories\ForumRepository;
use App\Repositories\TopicRepository;

class ForumController extends Controller
{
    public function show(Request $request): Response
    {
        $repository = $this->container->make(ForumRepository::class);
        $forum = $repository->findBySlug((string) $request->routeParam('slug'));

        if ($forum === null) {
            throw new NotFoundException();
        }

        if (!$repository->canView($forum)) {
            throw new ForbiddenException();
        }

        if (!empty($forum['password_hash']) && !$this->hasPasswordAccess((int) $forum['id'], $forum)) {
            return $this->view('forum.password', [
                'title' => $forum['name'],
                'forum' => $forum,
                'activeChannel' => $forum['slug'],
                'activePage' => 'forums',
            ]);
        }

        $topics = $repository->paginateTopics((int) $forum['id'], $request);
        $topicRepository = $this->container->make(TopicRepository::class);
        $userId = user_id();

        if ($userId !== null) {
            foreach ($topics['topics'] as &$topic) {
                $read = $this->container->make(\App\Core\Database::class)->scalar(
                    'SELECT last_read_at FROM topic_reads WHERE user_id = ? AND topic_id = ?',
                    [$userId, (int) $topic['id']]
                );
                $topic['is_unread'] = $read === null || strtotime((string) $topic['last_post_at'] . ' UTC') > strtotime((string) $read . ' UTC');
            }
            unset($topic);
        }

        return $this->view('forum.show', [
            'title' => $forum['name'],
            'forum' => $forum,
            'topics' => $topics['topics'],
            'paginator' => $topics['paginator'],
            'subforums' => $repository->subforums((int) $forum['id']),
            'prefixes' => $topicRepository->prefixes((int) $forum['id']),
            'canCreate' => can('forum.create_topic', $this->forumContext($forum)),
            'canModerate' => can('moderation.approve', $this->forumContext($forum)),
            'activeChannel' => $forum['slug'],
            'activePage' => 'forums',
        ]);
    }

    public function unlock(Request $request): Response
    {
        $repository = $this->container->make(ForumRepository::class);
        $forum = $repository->findBySlug((string) $request->routeParam('slug'));

        if ($forum === null || !$repository->canView($forum)) {
            throw new NotFoundException();
        }

        $session = $this->container->make(Session::class);
        $access = $session->get('__forum_access', []);
        $access = is_array($access) ? $access : [];
        $password = (string) $request->input('password', '');

        if (empty($forum['password_hash']) || password_verify($password, (string) $forum['password_hash'])) {
            $access[(int) $forum['id']] = true;
            $session->put('__forum_access', $access);

            return $this->redirect(route('forum.show', ['slug' => $forum['slug']]));
        }

        $session->flash('error', __('forum.wrong_password'));

        return $this->redirect(route('forum.show', ['slug' => $forum['slug']]));
    }

    public function markRead(Request $request): Response
    {
        $user = $this->requireUser();
        $repository = $this->container->make(ForumRepository::class);
        $forum = $repository->findBySlug((string) $request->routeParam('slug'));

        if ($forum === null) {
            throw new NotFoundException();
        }

        $repository->markRead((int) $user['id'], (int) $forum['id']);

        if ($request->wantsJson()) {
            return $this->json(['ok' => true]);
        }

        return $this->back($request, route('forum.show', ['slug' => $forum['slug']]));
    }

    private function hasPasswordAccess(int $forumId, array $forum): bool
    {
        $session = $this->container->make(Session::class);
        $access = $session->get('__forum_access', []);

        if (is_array($access) && !empty($access[$forumId])) {
            return true;
        }

        return can('moderation.approve', $this->forumContext($forum));
    }
}
