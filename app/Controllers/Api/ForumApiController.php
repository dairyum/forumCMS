<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Gate;
use App\Repositories\ForumRepository;

class ForumApiController extends Controller
{
    public function index(Request $request): Response
    {
        $repo = $this->container->make(ForumRepository::class);
        $groups = $repo->index();
        $forums = [];

        foreach ($groups as $group) {
            foreach ($group['forums'] as $forum) {
                $forums[] = [
                    'id' => (int) $forum['id'],
                    'category_id' => (int) $forum['category_id'],
                    'category' => $group['category']['name'],
                    'name' => $forum['name'],
                    'slug' => $forum['slug'],
                    'description' => $forum['description'],
                    'type' => $forum['type'],
                    'is_read_only' => (int) $forum['is_read_only'],
                    'is_private' => (int) $forum['is_private'],
                    'topics_count' => (int) $forum['topics_count'],
                    'posts_count' => (int) $forum['posts_count'],
                    'last_post_at' => $forum['last_post_at'],
                ];
            }
        }

        return $this->json(['data' => $forums, 'meta' => ['total' => count($forums)]]);
    }
}
