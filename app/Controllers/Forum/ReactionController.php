<?php

declare(strict_types=1);

namespace App\Controllers\Forum;

use App\Core\Controller;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Exceptions\TooManyRequestsException;
use App\Repositories\PostRepository;
use App\Services\ReactionService;

class ReactionController extends Controller
{
    public function toggle(Request $request): Response
    {
        $user = $this->requireUser();
        $postRepository = $this->container->make(PostRepository::class);
        $post = $postRepository->find((int) $request->routeParam('id'));

        if ($post === null) {
            throw new NotFoundException();
        }

        if (!can('forum.react', ['forum_id' => (int) $post['forum_id']])) {
            throw new ForbiddenException();
        }

        [$allowed, , $retryAfter] = $this->container->make(RateLimiter::class)->attempt('reaction:' . (int) $user['id'], 60, 60);

        if (!$allowed) {
            throw new TooManyRequestsException(__('errors.too_many_requests'), $retryAfter);
        }

        $slug = (string) $request->input('reaction', 'like');
        $result = $this->container->make(ReactionService::class)->toggle((int) $post['id'], $user, $slug);

        if ($request->wantsJson()) {
            return $this->json(['ok' => true] + $result);
        }

        return $this->back($request, route('topic.show', ['id' => (int) $post['topic_id'], 'slug' => $post['topic_slug']]));
    }
}
