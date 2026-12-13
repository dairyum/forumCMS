<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\SearchService;

class SearchController extends Controller
{
    public function index(Request $request): Response
    {
        $query = trim((string) $request->query('q', ''));
        $service = $this->container->make(SearchService::class);
        $results = ['topics' => [], 'users' => [], 'total' => 0];

        if ($query !== '' && mb_strlen($query) >= 2) {
            $results = $service->search($query, [
                'author' => $request->query('author', ''),
                'forum_id' => $request->integer('forum_id'),
                'tag' => $request->query('tag', ''),
                'sort' => $request->query('sort', 'relevance'),
                'solved' => $request->boolean('solved'),
                'unanswered' => $request->boolean('unanswered'),
                'date_from' => $request->query('date_from', ''),
                'date_to' => $request->query('date_to', ''),
            ], 30);
        }

        return $this->view('search.index', [
            'title' => __('nav.search'),
            'query' => $query,
            'topics' => $results['topics'],
            'users' => $results['users'],
            'popularTags' => $service->popularTags(12),
            'activePage' => 'search',
        ]);
    }
}
