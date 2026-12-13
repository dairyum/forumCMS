<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\SearchService;

class SearchApiController extends Controller
{
    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));

        if (mb_strlen($q) < 2) {
            return $this->json(['error' => 'Query must be at least 2 characters.', 'code' => 'validation_error'], 422);
        }

        $results = $this->container->make(SearchService::class)->search($q, [
            'sort' => (string) $request->query('sort', 'relevance'),
            'author' => (string) $request->query('author', ''),
            'tag' => (string) $request->query('tag', ''),
            'forum_id' => $request->integer('forum_id'),
            'solved' => $request->boolean('solved'),
            'unanswered' => $request->boolean('unanswered'),
        ], 50);

        return $this->json(['data' => $results]);
    }
}
