<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Cache;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;

class SitemapController extends Controller
{
    public function index(Request $request): Response
    {
        $xml = $this->container->make(Cache::class)->remember('seo.sitemap', 1800, function (): string {
            $db = $this->container->make(Database::class);
            $base = rtrim((string) config('app.url'), '/');
            $entries = [
                ['loc' => $base . '/', 'lastmod' => gmdate('c')],
            ];

            $topics = $db->select(
                'SELECT t.slug, t.id, t.last_post_at, t.created_at
                 FROM topics t JOIN forums f ON f.id = t.forum_id
                 WHERE t.deleted_at IS NULL AND t.is_approved = 1 AND t.is_private = 0
                   AND t.scheduled_at IS NULL AND f.is_visible = 1 AND f.is_private = 0
                 ORDER BY t.last_post_at DESC LIMIT 5000'
            );

            foreach ($topics as $topic) {
                $entries[] = [
                    'loc' => $base . '/t/' . (int) $topic['id'] . '/' . rawurlencode((string) $topic['slug']),
                    'lastmod' => gmdate('c', strtotime((string) ($topic['last_post_at'] ?: $topic['created_at']) . ' UTC')),
                ];
            }

            $pages = $db->select('SELECT slug, updated_at, created_at FROM pages WHERE status = ?', ['published']);

            foreach ($pages as $page) {
                $entries[] = [
                    'loc' => $base . '/pages/' . rawurlencode((string) $page['slug']),
                    'lastmod' => gmdate('c', strtotime((string) ($page['updated_at'] ?: $page['created_at']) . ' UTC')),
                ];
            }

            $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
            $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

            foreach ($entries as $entry) {
                $xml .= '  <url><loc>' . htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>'
                    . '<lastmod>' . $entry['lastmod'] . '</lastmod></url>' . "\n";
            }

            $xml .= '</urlset>';

            return $xml;
        });

        return new Response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=1800',
        ]);
    }

    public function robots(Request $request): Response
    {
        $base = rtrim((string) config('app.url'), '/');
        $robots = (string) setting('seo.robots', 'index,follow');
        $disallow = "Disallow: /admin\nDisallow: /messages\nDisallow: /notifications\nDisallow: /settings\nDisallow: /install\nDisallow: /api/\n";
        $allow = str_contains($robots, 'noindex') ? 'Disallow: /' : 'Allow: /';

        $content = "User-agent: *\n" . $allow . "\n" . $disallow . "\nSitemap: " . $base . "/sitemap.xml\n";

        return new Response($content, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
