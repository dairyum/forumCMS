<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Str;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Services\Sanitizer;

class PageAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('admin.pages');

        return $this->view('admin.pages.index', [
            'title' => __('admin.pages'),
            'pages' => $this->container->make(Database::class)->select('SELECT * FROM pages ORDER BY slug ASC, locale ASC'),
            'activePage' => 'admin.pages',
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('admin.pages');

        return $this->view('admin.pages.form', [
            'title' => __('admin.create_page'),
            'page' => null,
            'activePage' => 'admin.pages',
        ]);
    }

    public function store(Request $request): Response
    {
        $this->authorize('admin.pages');
        $data = $this->validated($request);
        $id = $this->container->make(Database::class)->insert('pages', array_merge($data, [
            'created_at' => utc_now(),
            'published_at' => $data['status'] === 'published' ? utc_now() : null,
        ]));

        $this->audit('page.create', $id);
        $this->container->make(Session::class)->flash('success', __('admin.page_saved'));

        return $this->redirect(route('admin.pages.edit', ['id' => $id]));
    }

    public function edit(Request $request): Response
    {
        $this->authorize('admin.pages');
        $page = $this->container->make(Database::class)->first('SELECT * FROM pages WHERE id = ?', [(int) $request->routeParam('id')]);

        if ($page === null) {
            throw new NotFoundException();
        }

        return $this->view('admin.pages.form', [
            'title' => __('admin.edit') . ': ' . $page['title'],
            'page' => $page,
            'activePage' => 'admin.pages',
        ]);
    }

    public function update(Request $request): Response
    {
        $this->authorize('admin.pages');
        $db = $this->container->make(Database::class);
        $page = $db->first('SELECT * FROM pages WHERE id = ?', [(int) $request->routeParam('id')]);

        if ($page === null) {
            throw new NotFoundException();
        }

        $data = $this->validated($request, (int) $page['id']);
        $data['updated_at'] = utc_now();

        if ($data['status'] === 'published' && empty($page['published_at'])) {
            $data['published_at'] = utc_now();
        }

        $db->update('pages', $data, 'id = :id', ['id' => (int) $page['id']]);
        $this->audit('page.update', (int) $page['id']);
        $this->container->make(Session::class)->flash('success', __('admin.page_saved'));

        return $this->redirect(route('admin.pages.edit', ['id' => (int) $page['id']]));
    }

    public function destroy(Request $request): Response
    {
        $this->authorize('admin.pages');
        $id = (int) $request->routeParam('id');
        $db = $this->container->make(Database::class);
        $page = $db->first('SELECT * FROM pages WHERE id = ?', [$id]);

        if ($page === null) {
            throw new NotFoundException();
        }

        $db->execute('DELETE FROM pages WHERE id = ?', [$id]);
        $this->audit('page.delete', $id);
        $this->container->make(Session::class)->flash('success', __('admin.page_deleted'));

        return $this->redirect(route('admin.pages'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $validator = $this->container->make(\App\Core\Validator::class);

        if (!$validator->validate($request->all(), [
            'title' => 'required|string|min:2|max:255',
            'slug' => 'nullable|string|max:180|alpha_dash',
            'content' => 'required|string|max:200000',
            'excerpt' => 'nullable|string|max:500',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:320',
            'status' => 'required|in:published,draft',
            'locale' => 'nullable|in:es,en',
        ])) {
            throw new ValidationException($validator->errors());
        }

        $data = $validator->validated();
        $slug = Str::slug((string) ($data['slug'] ?: $data['title']));
        $db = $this->container->make(Database::class);
        $duplicate = (int) $db->scalar(
            'SELECT COUNT(*) FROM pages WHERE slug = ? AND (locale = ? OR (locale IS NULL AND ? IS NULL))' . ($ignoreId !== null ? ' AND id <> ?' : ''),
            $ignoreId !== null
                ? [$slug, $data['locale'] ?: null, $data['locale'] ?: null, $ignoreId]
                : [$slug, $data['locale'] ?: null, $data['locale'] ?: null]
        );

        if ($duplicate > 0) {
            $slug .= '-' . substr(bin2hex(random_bytes(3)), 0, 4);
        }

        return [
            'slug' => $slug,
            'title' => $data['title'],
            'excerpt' => $data['excerpt'] ?? null,
            'content' => $this->container->make(Sanitizer::class)->clean((string) $data['content']),
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'template' => 'default',
            'status' => $data['status'],
            'locale' => $data['locale'] ?: null,
            'is_system' => $ignoreId !== null ? (int) ($db->scalar('SELECT is_system FROM pages WHERE id = ?', [$ignoreId]) ?? 0) : 0,
        ];
    }

    private function audit(string $action, int $id): void
    {
        try {
            $this->container->make(Database::class)->insert('audit_logs', [
                'admin_id' => user_id(),
                'action' => $action,
                'object_type' => 'page',
                'object_id' => $id,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'created_at' => utc_now(),
            ]);
        } catch (\Throwable) {
        }
    }
}
