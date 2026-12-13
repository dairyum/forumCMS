<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

/**
 * Role based access control with scoped permission overrides.
 *
 * Resolution order:
 *   1. Superadministrator bypass.
 *   2. Base role permissions.
 *   3. Scoped overrides, most specific wins: forum > category > global.
 *   4. At the same scope, user overrides beat role overrides.
 *   5. Within the same scope and subject type, an explicit deny wins.
 */
class Gate
{
    /** @var array<string, bool> */
    private array $cache = [];

    /** @var array<int, string>|null */
    private ?array $roleSlugs = null;

    /** @var array<string, int> */
    private array $roleIdsBySlug = [];

    public function __construct(
        private readonly Database $db,
        private readonly Auth $auth,
        private readonly Settings $settings
    ) {
    }

    public function allows(string $permission, ?array $context = null): bool
    {
        $user = $this->auth->user();
        $userId = $user !== null ? (int) $user['id'] : null;

        if ($user !== null && $this->isSuperAdmin($user)) {
            return true;
        }

        $roleIds = $this->roleIds($user);

        if ($roleIds === []) {
            return false;
        }

        $cacheKey = implode(',', $roleIds) . '|' . ($userId ?? 0) . '|' . $permission . '|' . $this->contextKey($context);

        if (array_key_exists($cacheKey, $this->cache)) {
            return $this->cache[$cacheKey];
        }

        $base = (int) $this->db->scalar(
            'SELECT COUNT(*) FROM role_permissions rp
             JOIN permissions p ON p.id = rp.permission_id
             WHERE p.slug = ? AND rp.role_id IN (' . implode(',', array_map('intval', $roleIds)) . ')',
            [$permission]
        ) > 0;

        $decision = $this->resolveOverride($permission, $roleIds, $userId, $context);

        if ($decision !== null) {
            $base = $decision;
        }

        return $this->cache[$cacheKey] = $base;
    }

    public function denies(string $permission, ?array $context = null): bool
    {
        return !$this->allows($permission, $context);
    }

    public function isSuperAdmin(?array $user = null): bool
    {
        $user ??= $this->auth->user();

        if ($user === null) {
            return false;
        }

        return (int) ($user['is_super_admin'] ?? 0) === 1
            || ($user['role_slug'] ?? null) === 'superadministrator';
    }

    public function hasRole(string $slug): bool
    {
        return in_array($slug, $this->roleSlugs(), true);
    }

    /** @return array<int, string> */
    public function roleSlugs(): array
    {
        if ($this->roleSlugs !== null) {
            return $this->roleSlugs;
        }

        $user = $this->auth->user();

        if ($user === null) {
            return $this->roleSlugs = ['guest'];
        }

        $rows = $this->db->select(
            'SELECT DISTINCT r.slug FROM roles r
             WHERE r.id = ? OR r.id IN (SELECT role_id FROM user_roles WHERE user_id = ?)',
            [(int) $user['role_id'], (int) $user['id']]
        );

        return $this->roleSlugs = array_values(array_map(static fn (array $row): string => (string) $row['slug'], $rows));
    }

    /**
     * @return array<int, int>
     */
    private function roleIds(?array $user): array
    {
        if ($user === null) {
            $guest = $this->roleIdBySlug('guest');

            return $guest > 0 ? [$guest] : [];
        }

        $ids = [(int) $user['role_id']];

        foreach ($this->db->select('SELECT role_id FROM user_roles WHERE user_id = ?', [(int) $user['id']]) as $row) {
            $ids[] = (int) $row['role_id'];
        }

        return array_values(array_unique(array_filter($ids)));
    }

    private function roleIdBySlug(string $slug): int
    {
        if (isset($this->roleIdsBySlug[$slug])) {
            return $this->roleIdsBySlug[$slug];
        }

        try {
            $id = (int) $this->db->scalar('SELECT id FROM roles WHERE slug = ? LIMIT 1', [$slug]);
        } catch (Throwable) {
            $id = 0;
        }

        return $this->roleIdsBySlug[$slug] = $id;
    }

    private function contextKey(?array $context): string
    {
        if ($context === null) {
            return '';
        }

        return (string) ($context['forum_id'] ?? '') . ':' . (string) ($context['category_id'] ?? '');
    }

    /**
     * Returns null when no override applies.
     */
    private function resolveOverride(string $permission, array $roleIds, ?int $userId, ?array $context): ?bool
    {
        $forumId = isset($context['forum_id']) ? (int) $context['forum_id'] : null;
        $categoryId = isset($context['category_id']) ? (int) $context['category_id'] : null;

        $sql = 'SELECT forum_id, category_id, role_id, user_id, allowed
                FROM forum_permissions
                WHERE permission = ?
                  AND (forum_id IS NULL' . ($forumId !== null ? ' OR forum_id = ?' : '') . ')
                  AND (category_id IS NULL' . ($categoryId !== null ? ' OR category_id = ?' : '') . ')
                  AND (user_id = ?';
        $bindings = [$permission];

        if ($forumId !== null) {
            $bindings[] = $forumId;
        }

        if ($categoryId !== null) {
            $bindings[] = $categoryId;
        }

        $bindings[] = $userId ?? 0;

        if ($roleIds !== []) {
            $sql .= ' OR role_id IN (' . implode(',', array_map('intval', $roleIds)) . ')';
        }

        $sql .= ')';

        $rows = $this->db->select($sql, $bindings);

        if ($rows === []) {
            return null;
        }

        $candidates = [];

        foreach ($rows as $row) {
            $rowForum = $row['forum_id'] !== null ? (int) $row['forum_id'] : null;
            $rowCategory = $row['category_id'] !== null ? (int) $row['category_id'] : null;

            if ($rowForum !== null && $rowForum !== $forumId) {
                continue;
            }

            if ($rowCategory !== null && $rowCategory !== $categoryId) {
                continue;
            }

            $scope = $rowForum !== null ? 3 : ($rowCategory !== null ? 2 : 1);
            $isUser = $row['user_id'] !== null && (int) $row['user_id'] === $userId;

            if (!$isUser && $row['role_id'] !== null && !in_array((int) $row['role_id'], $roleIds, true)) {
                continue;
            }

            $candidates[] = [
                'scope' => $scope,
                'user' => $isUser ? 1 : 0,
                'allowed' => (int) $row['allowed'] === 1,
            ];
        }

        if ($candidates === []) {
            return null;
        }

        usort($candidates, static fn (array $a, array $b): int => [$b['scope'], $b['user']] <=> [$a['scope'], $a['user']]);

        $bestScope = $candidates[0]['scope'];
        $bestUser = $candidates[0]['user'];
        $allowed = null;

        foreach ($candidates as $candidate) {
            if ($candidate['scope'] !== $bestScope || $candidate['user'] !== $bestUser) {
                break;
            }

            if ($candidate['allowed'] === false) {
                return false;
            }

            $allowed = true;
        }

        return $allowed;
    }
}
