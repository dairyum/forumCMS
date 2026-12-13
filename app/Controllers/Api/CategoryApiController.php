<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\ForumRepository;

class CategoryApiController extends Controller
{
    public function index(Request $request): Response
    {
        $repo = $this->container->make(ForumRepository::class);
        $groups = $repo->index();
        $categories = [];

        foreach ($groups as $group) {
            $categories[] = [
                'id' => (int) $group['category']['id'],
                'name' => $group['category']['name'],
                'slug' => $group['category']['slug'],
                'description' => $group['category']['description'],
                'forums' => array_map(static fn (array $forum): array => [
                    'id' => (int) $forum['id'],
                    'name' => $forum['name'],
                    'slug' => $forum['slug'],
                    'description' => $forum['description'],
                    'topics_count' => (int) $forum['topics_count'],
                    'posts_count' => (int) $forum['posts_count'],
                    'is_private' => (int) $forum['is_private'],
                ], $group['forums']),
            ];
        }

        return $this->json(['data' => $categories]);
    }
}
