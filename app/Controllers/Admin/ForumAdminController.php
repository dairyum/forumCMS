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
use App\Repositories\ForumRepository;

class ForumAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('admin.forums');
        $repo = $this->container->make(ForumRepository::class);

        return $this->view('admin.forums.index', [
            'title' => __('admin.forums'),
            'categories' => $repo->categories(),
            'forums' => $repo->allForAdmin(),
            'activePage' => 'admin.forums',
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('admin.forums');
        $function = $this->container->make(Database::class);

        return $this->view('admin.forums.form', [
            'title' => __('admin.create_forum'),
            'forum' => null,
            'categories' => $function->select('SELECT * FROM categories ORDER BY position ASC, name ASC'),
            'forums' => $function->select('SELECT id, name, category_id FROM forums ORDER BY name ASC'),
            'activePage' => 'admin.forums',
        ]);
    }

    public function edit(Request $request): Response
    {
        $this->authorize('admin.forums');
        $db = $this->container->make(Database::class);
        $forum = $db->first('SELECT * FROM forums WHERE id = ?', [(int) $request->routeParam('id')]);

        if ($forum === null) {
            throw new NotFoundException();
        }

        return $this->view('admin.forums.form', [
            'title' => __('admin.edit') . ': ' . $forum['name'],
            'forum' => $forum,
            'categories' => $db->select('SELECT * FROM categories ORDER BY position ASC, name ASC'),
            'forums' => $db->select('SELECT id, name, category_id FROM forums WHERE id <> ? ORDER BY name ASC', [(int) $forum['id']]),
            'activePage' => 'admin.forums',
        ]);
    }

    public function store(Request $request): Response
    {
        $this->authorize('admin.forums');
        $data = $this->validated($request);

        $forumId = $this->container->make(Database::class)->insert('forums', array_merge($data, [
            'created_at' => utc_now(),
        ]));

        $this->audit('forum.create', 'forum', $forumId);
        $this->container->make(Session::class)->flash('success', __('admin.forum_saved'));

        return $this->redirect(route('admin.forums.edit', ['id' => $forumId]));
    }

    public function update(Request $request): Response
    {
        $this->authorize('admin.forums');
        $db = $this->container->make(Database::class);
        $forum = $db->first('SELECT * FROM forums WHERE id = ?', [(int) $request->routeParam('id')]);

        if ($forum === null) {
            throw new NotFoundException();
        }

        $data = $this->validated($request, (int) $forum['id']);
        $db->update('forums', array_merge($data, ['updated_at' => utc_now()]), 'id = :id', ['id' => (int) $forum['id']]);

        $this->audit('forum.update', 'forum', (int) $forum['id']);
        $this->container->make(Session::class)->flash('success', __('admin.forum_saved'));

        return $this->redirect(route('admin.forums.edit', ['id' => (int) $forum['id']]));
    }

    public function destroy(Request $request): Response
    {
        $this->authorize('admin.forums');
        $db = $this->container->make(Database::class);
        $forum = $db->first('SELECT * FROM forums WHERE id = ?', [(int) $request->routeParam('id')]);

        if ($forum === null) {
            throw new NotFoundException();
        }

        $topics = (int) $db->scalar('SELECT COUNT(*) FROM topics WHERE forum_id = ?', [(int) $forum['id']]);

        if ($topics > 0) {
            $db->execute('UPDATE forums SET is_visible = 0, is_archived = 1 WHERE id = ?', [(int) $forum['id']]);
            $this->container->make(Session::class)->flash('status', __('admin.forum_archived_instead'));
        } else {
            $db->execute('DELETE FROM forums WHERE id = ?', [(int) $forum['id']]);
            $this->container->make(Session::class)->flash('success', __('admin.forum_deleted'));
        }

        $this->audit('forum.delete', 'forum', (int) $forum['id']);

        return $this->redirect(route('admin.forums'));
    }

    public function storeCategory(Request $request): Response
    {
        $this->authorize('admin.forums');
        $data = $this->validatedCategory($request);
        $id = $this->container->make(Database::class)->insert('categories', array_merge($data, ['created_at' => utc_now()]));
        $this->audit('category.create', 'category', $id);
        $this->container->make(Session::class)->flash('success', __('admin.category_saved'));

        return $this->redirect(route('admin.forums'));
    }

    public function updateCategory(Request $request): Response
    {
        $this->authorize('admin.forums');
        $id = (int) $request->routeParam('id');
        $exists = $this->container->make(Database::class)->scalar('SELECT COUNT(*) FROM categories WHERE id = ?', [$id]);

        if ((int) $exists === 0) {
            throw new NotFoundException();
        }

        $this->container->make(Database::class)->update(
            'categories',
            array_merge($this->validatedCategory($request, $id), ['updated_at' => utc_now()]),
            'id = :id',
            ['id' => $id]
        );
        $this->audit('category.update', 'category', $id);
        $this->container->make(Session::class)->flash('success', __('admin.category_saved'));

        return $this->redirect(route('admin.forums'));
    }

    public function destroyCategory(Request $request): Response
    {
        $this->authorize('admin.forums');
        $id = (int) $request->routeParam('id');
        $db = $this->container->make(Database::class);
        $forums = (int) $db->scalar('SELECT COUNT(*) FROM forums WHERE category_id = ?', [$id]);

        if ($forums > 0) {
            throw new ValidationException(['category' => [__('admin.category_not_empty')]]);
        }

        $db->execute('DELETE FROM categories WHERE id = ?', [$id]);
        $this->audit('category.delete', 'category', $id);
        $this->container->make(Session::class)->flash('success', __('admin.category_deleted'));

        return $this->redirect(route('admin.forums'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $validator = $this->container->make(\App\Core\Validator::class);
        $rules = [
            'name' => 'required|string|min:2|max:150',
            'slug' => 'nullable|string|max:180|alpha_dash',
            'description' => 'nullable|string|max:1000',
            'rules' => 'nullable|string|max:20000',
            'category_id' => 'required|integer|exists:categories,id',
            'parent_id' => 'nullable|integer',
            'type' => 'required|in:discussion,qa,support,suggestions,announcements,link,resources,private',
            'link_url' => 'nullable|url|max:500',
            'icon' => 'nullable|string|max:100',
            'color' => 'nullable|string|max:20',
            'position' => 'nullable|integer',
            'password' => 'nullable|string|max:255',
        ];

        if (!$validator->validate($request->all(), $rules)) {
            throw new ValidationException($validator->errors());
        }

        $data = $validator->validated();
        $slug = Str::slug((string) ($data['slug'] ?: $data['name']));

        $duplicate = (int) $this->container->make(Database::class)->scalar(
            'SELECT COUNT(*) FROM forums WHERE slug = ?' . ($ignoreId !== null ? ' AND id <> ?' : ''),
            $ignoreId !== null ? [$slug, $ignoreId] : [$slug]
        );

        if ($duplicate > 0) {
            $slug .= '-' . substr(bin2hex(random_bytes(3)), 0, 4);
        }

        $passwordHash = $ignoreId !== null
            ? (string) $this->container->make(Database::class)->scalar('SELECT password_hash FROM forums WHERE id = ?', [$ignoreId])
            : null;

        if (!empty($data['password'])) {
            $passwordHash = password_hash((string) $data['password'], PASSWORD_DEFAULT);
        } elseif ($request->boolean('remove_password')) {
            $passwordHash = null;
        }

        return [
            'category_id' => (int) $data['category_id'],
            'parent_id' => !empty($data['parent_id']) ? (int) $data['parent_id'] : null,
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'rules' => $data['rules'] ?? null,
            'icon' => $data['icon'] ?? null,
            'color' => $data['color'] ?? null,
            'type' => $data['type'],
            'link_url' => $data['link_url'] ?? null,
            'password_hash' => $passwordHash,
            'is_private' => $request->boolean('is_private') ? 1 : 0,
            'is_read_only' => $request->boolean('is_read_only') ? 1 : 0,
            'is_archived' => $request->boolean('is_archived') ? 1 : 0,
            'require_approval' => $request->boolean('require_approval') ? 1 : 0,
            'is_visible' => $request->boolean('is_visible', true) ? 1 : 0,
            'position' => (int) ($data['position'] ?? 0),
        ];
    }

    /** @return array<string, mixed> */
    private function validatedCategory(Request $request, ?int $ignoreId = null): array
    {
        $validator = $this->container->make(\App\Core\Validator::class);

        if (!$validator->validate($request->all(), [
            'name' => 'required|string|min:2|max:120',
            'slug' => 'nullable|string|max:150|alpha_dash',
            'description' => 'nullable|string|max:1000',
            'icon' => 'nullable|string|max:100',
            'color' => 'nullable|string|max:20',
            'position' => 'nullable|integer',
        ])) {
            throw new ValidationException($validator->errors());
        }

        $data = $validator->validated();
        $slug = Str::slug((string) ($data['slug'] ?: $data['name']));
        $duplicate = (int) $this->container->make(Database::class)->scalar(
            'SELECT COUNT(*) FROM categories WHERE slug = ?' . ($ignoreId !== null ? ' AND id <> ?' : ''),
            $ignoreId !== null ? [$slug, $ignoreId] : [$slug]
        );

        if ($duplicate > 0) {
            $slug .= '-' . substr(bin2hex(random_bytes(3)), 0, 4);
        }

        return [
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'icon' => $data['icon'] ?? null,
            'color' => $data['color'] ?? null,
            'position' => (int) ($data['position'] ?? 0),
            'is_visible' => $request->boolean('is_visible', true) ? 1 : 0,
        ];
    }

    private function audit(string $action, string $type, int $id): void
    {
        try {
            $this->container->make(Database::class)->insert('audit_logs', [
                'admin_id' => user_id(),
                'action' => $action,
                'object_type' => $type,
                'object_id' => $id,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'created_at' => utc_now(),
            ]);
        } catch (\Throwable) {
        }
    }
}
