<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\NotFoundException;

class PageController extends Controller
{
    public function show(Request $request): Response
    {
        $slug = (string) $request->routeParam('slug');
        $locale = locale();

        $page = $this->container->make(Database::class)->first(
            'SELECT * FROM pages WHERE slug = ? AND status = ? AND (locale = ? OR locale IS NULL)
             ORDER BY locale IS NULL ASC LIMIT 1',
            [$slug, 'published', $locale]
        );

        if ($page === null) {
            throw new NotFoundException();
        }

        return $this->view('pages.show', [
            'title' => $page['meta_title'] ?: $page['title'],
            'metaDescription' => $page['meta_description'] ?: $page['excerpt'],
            'page' => $page,
            'activePage' => 'pages',
        ]);
    }
}
