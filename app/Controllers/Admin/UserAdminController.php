<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Services\NotificationService;

class UserAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('admin.users');
        $db = $this->container->make(Database::class);
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $roleId = (int) $request->query('role', 0);
        $where = 'u.deleted_at IS NULL';
        $bindings = [];

        if ($q !== '') {
            $where .= ' AND (u.username LIKE ? OR u.email LIKE ? OR u.display_name LIKE ?)';
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
            $bindings = [$like, $like, $like];
        }

        if ($status !== '' && in_array($status, ['active', 'inactive', 'suspended', 'pending', 'deleted'], true)) {
            $where .= ' AND u.status = ?';
            $bindings[] = $status;
        }

        if ($roleId > 0) {
            $where .= ' AND (u.role_id = ? OR u.id IN (SELECT user_id FROM user_roles WHERE role_id = ?))';
            $bindings[] = $roleId;
            $bindings[] = $roleId;
        }

        $total = (int) $db->scalar('SELECT COUNT(*) FROM users u WHERE ' . $where, $bindings);
        $paginator = Paginator::fromRequest($request, $total, 25);

        $users = $db->select(
            'SELECT u.id, u.username, u.email, u.display_name, u.avatar_path, u.status, u.is_super_admin,
                    u.email_verified_at, u.created_at, u.last_login_at, u.posts, u.reputation,
                    r.name AS role_name, r.slug AS role_slug, r.color AS role_color
             FROM users u LEFT JOIN roles r ON r.id = u.role_id
             WHERE ' . $where . '
             ORDER BY u.id DESC
             LIMIT ' . $paginator->perPage . ' OFFSET ' . $paginator->offset(),
            $bindings
        );

        return $this->view('admin.users.index', [
            'title' => __('admin.users'),
            'users' => $users,
            'paginator' => $paginator,
            'roles' => $db->select('SELECT * FROM roles ORDER BY priority DESC, name ASC'),
            'query' => $q,
            'statusFilter' => $status,
            'roleFilter' => $roleId,
            'activePage' => 'admin.users',
        ]);
    }

    public function edit(Request $request): Response
    {
        $this->authorize('admin.users');
        $db = $this->container->make(Database::class);
        $user = $db->first(
            'SELECT u.*, r.name AS role_name FROM users u LEFT JOIN roles r ON r.id = u.role_id WHERE u.id = ?',
            [(int) $request->routeParam('id')]
        );

        if ($user === null) {
            throw new NotFoundException();
        }

        return $this->view('admin.users.edit', [
            'title' => __('admin.users') . ': ' . $user['username'],
            'user' => $user,
            'roles' => $db->select('SELECT * FROM roles ORDER BY priority DESC, name ASC'),
            'bans' => $db->select(
                'SELECT b.*, u.username AS issuer FROM bans b LEFT JOIN users u ON u.id = b.banned_by WHERE b.user_id = ? ORDER BY b.id DESC LIMIT 10',
                [(int) $user['id']]
            ),
            'warnings' => $db->select(
                'SELECT w.*, u.username AS issuer FROM warnings w LEFT JOIN users u ON u.id = w.issued_by WHERE w.user_id = ? ORDER BY w.id DESC LIMIT 10',
                [(int) $user['id']]
            ),
            'activePage' => 'admin.users',
        ]);
    }

    public function update(Request $request): Response
    {
        $this->authorize('admin.users');
        $db = $this->container->make(Database::class);
        $user = $db->first('SELECT * FROM users WHERE id = ?', [(int) $request->routeParam('id')]);

        if ($user === null) {
            throw new NotFoundException();
        }

        $validator = $this->container->make(\App\Core\Validator::class);

        if (!$validator->validate($request->all(), [
            'username' => 'required|username|unique:users,username,' . (int) $user['id'],
            'email' => 'required|email|max:190|unique:users,email,' . (int) $user['id'],
            'display_name' => 'nullable|string|max:80',
            'role_id' => 'required|integer|exists:roles,id',
            'status' => 'required|in:active,inactive,suspended,pending',
        ])) {
            throw new ValidationException($validator->errors());
        }

        $roleId = (int) $request->input('role_id');
        $current = $this->requireUser();
        $gate = $this->container->make(\App\Core\Gate::class);

        if ($gate->isSuperAdmin($user) && !$gate->isSuperAdmin()) {
            throw new ForbiddenException(__('admin.access_denied'));
        }

        $targetRoleSlug = (string) $db->scalar('SELECT slug FROM roles WHERE id = ?', [$roleId]);

        if ($targetRoleSlug === 'superadministrator' && !$gate->isSuperAdmin()) {
            throw new ForbiddenException(__('admin.access_denied'));
        }

        if ((int) $user['id'] === (int) $current['id'] && $roleId !== (int) $user['role_id'] && !$gate->isSuperAdmin()) {
            throw new ForbiddenException(__('admin.access_denied'));
        }

        $db->execute(
            'UPDATE users SET username = ?, email = ?, display_name = ?, role_id = ?, status = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?',
            [
                (string) $request->input('username'),
                strtolower((string) $request->input('email')),
                (string) ($request->input('display_name') ?: $request->input('username')),
                $roleId,
                (string) $request->input('status'),
                (int) $user['id'],
            ]
        );

        $this->audit('user.update', 'user', (int) $user['id'], ['status' => $user['status']], ['status' => $request->input('status')]);
        $this->container->make(Session::class)->flash('success', __('admin.user_updated'));

        return $this->redirect(route('admin.users.edit', ['id' => (int) $user['id']]));
    }

    public function status(Request $request): Response
    {
        $this->authorize('admin.users');
        $db = $this->container->make(Database::class);
        $user = $db->first('SELECT * FROM users WHERE id = ?', [(int) $request->routeParam('id')]);

        if ($user === null) {
            throw new NotFoundException();
        }

        if ((int) $user['id'] === (int) user_id()) {
            throw new ForbiddenException();
        }

        if ($this->container->make(\App\Core\Gate::class)->isSuperAdmin($user) && !$this->container->make(\App\Core\Gate::class)->isSuperAdmin()) {
            throw new ForbiddenException();
        }

        $action = (string) $request->input('action', '');

        if ($action === 'activate') {
            $db->execute('UPDATE users SET status = ?, is_banned = 0, updated_at = UTC_TIMESTAMP() WHERE id = ?', ['active', (int) $user['id']]);
            $message = __('admin.user_updated');
        } elseif ($action === 'suspend') {
            $days = max(1, min(3650, (int) $request->input('days', 7)));
            $db->execute('UPDATE users SET status = ?, is_banned = 1, updated_at = UTC_TIMESTAMP() WHERE id = ?', ['suspended', (int) $user['id']]);
            $db->insert('bans', [
                'user_id' => (int) $user['id'],
                'banned_by' => user_id(),
                'reason' => mb_substr((string) $request->input('reason', 'Policy violation'), 0, 255),
                'type' => 'login',
                'expires_at' => gmdate('Y-m-d H:i:s', time() + ($days * 86400)),
                'created_at' => utc_now(),
            ]);
            $db->execute('UPDATE user_sessions SET revoked_at = UTC_TIMESTAMP() WHERE user_id = ?', [(int) $user['id']]);
            $message = __('admin.user_updated');
        } elseif ($action === 'ban') {
            $db->execute('UPDATE users SET status = ?, is_banned = 1, updated_at = UTC_TIMESTAMP() WHERE id = ?', ['suspended', (int) $user['id']]);
            $db->insert('bans', [
                'user_id' => (int) $user['id'],
                'banned_by' => user_id(),
                'reason' => mb_substr((string) $request->input('reason', 'Policy violation'), 0, 255),
                'type' => 'permanent',
                'expires_at' => null,
                'created_at' => utc_now(),
            ]);
            $db->execute('UPDATE user_sessions SET revoked_at = UTC_TIMESTAMP() WHERE user_id = ?', [(int) $user['id']]);
            $message = __('admin.user_updated');
        } else {
            throw new ValidationException(['action' => [__('errors.bad_request')]]);
        }

        $this->audit('user.status.' . $action, 'user', (int) $user['id']);
        $this->container->make(Session::class)->flash('success', $message);

        return $this->redirect(route('admin.users.edit', ['id' => (int) $user['id']]));
    }

    public function verify(Request $request): Response
    {
        $this->authorize('admin.users');
        $this->container->make(Database::class)->execute(
            'UPDATE users SET email_verified_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP() WHERE id = ?',
            [(int) $request->routeParam('id')]
        );
        $this->audit('user.verify', 'user', (int) $request->routeParam('id'));
        $this->container->make(Session::class)->flash('success', __('admin.user_updated'));

        return $this->redirect(route('admin.users.edit', ['id' => (int) $request->routeParam('id')]));
    }

    public function delete(Request $request): Response
    {
        $this->authorize('admin.users');
        $id = (int) $request->routeParam('id');

        if ($id === (int) user_id()) {
            throw new ForbiddenException();
        }

        $db = $this->container->make(Database::class);
        $user = $db->first('SELECT * FROM users WHERE id = ?', [$id]);

        if ($user === null) {
            throw new NotFoundException();
        }

        if ($this->container->make(\App\Core\Gate::class)->isSuperAdmin($user) && !$this->container->make(\App\Core\Gate::class)->isSuperAdmin()) {
            throw new ForbiddenException(__('admin.access_denied'));
        }

        $anon = 'deleted-' . $id . '-' . substr(hash('sha256', (string) $user['email']), 0, 8);

        $db->transaction(function () use ($db, $user, $id, $anon): void {
            $db->execute(
                'UPDATE users SET username = ?, email = ?, display_name = ?, status = ?, deleted_at = UTC_TIMESTAMP(),
                    avatar_path = NULL, last_ip = NULL, registered_ip = NULL, password_hash = ? WHERE id = ?',
                [
                    $anon,
                    $anon . '@invalid.local',
                    $anon,
                    'deleted',
                    password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
                    $id,
                ]
            );
            $db->execute('DELETE FROM user_sessions WHERE user_id = ?', [$id]);
            $db->execute('DELETE FROM user_tokens WHERE user_id = ?', [$id]);
            $db->execute('UPDATE posts SET user_id = NULL WHERE user_id = ?', [$id]);
            $db->execute('UPDATE topics SET user_id = NULL WHERE user_id = ?', [$id]);
        });

        $this->audit('user.delete', 'user', $id);
        $this->container->make(Session::class)->flash('success', __('admin.user_deleted'));

        return $this->redirect(route('admin.users'));
    }

    private function reauthenticate(Request $request): void
    {
        $admin = $this->requireUser();
        $password = (string) $request->input('admin_password', '');

        if ($password === '' || !$this->container->make(\App\Core\Auth::class)->validateCredentials($admin, $password)) {
            throw new ValidationException(['admin_password' => [__('admin.reauth_required')]]);
        }
    }

    private function audit(string $action, string $type, int $id, array $before = null, array $after = null): void
    {
        try {
            $this->container->make(Database::class)->insert('audit_logs', [
                'admin_id' => user_id(),
                'action' => $action,
                'object_type' => $type,
                'object_id' => $id,
                'before_data' => $before !== null ? json_encode($before) : null,
                'after_data' => $after !== null ? json_encode($after) : null,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'created_at' => utc_now(),
            ]);
        } catch (\Throwable) {
        }
    }
}
