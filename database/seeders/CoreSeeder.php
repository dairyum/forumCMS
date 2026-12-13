<?php

declare(strict_types=1);

namespace App\Database\Seeders;

use PDO;

final class CoreSeeder extends Seeder
{
    /** @var array<string, array{name: string, priority: int, color: string, description: string}> */
    private const ROLES = [
        'superadministrator' => ['name' => 'Superadministrator', 'priority' => 100, 'color' => '#ef4444', 'description' => 'Full control over the installation.'],
        'administrator' => ['name' => 'Administrator', 'priority' => 90, 'color' => '#f97316', 'description' => 'Manages the community and settings.'],
        'moderator_global' => ['name' => 'Global Moderator', 'priority' => 70, 'color' => '#eab308', 'description' => 'Moderates all forums.'],
        'moderator_category' => ['name' => 'Category Moderator', 'priority' => 60, 'color' => '#84cc16', 'description' => 'Moderates assigned categories.'],
        'verified' => ['name' => 'Verified User', 'priority' => 40, 'color' => '#0ea5e9', 'description' => 'Identity manually verified.'],
        'vip' => ['name' => 'VIP Member', 'priority' => 35, 'color' => '#8b5cf6', 'description' => 'VIP membership privileges.'],
        'premium' => ['name' => 'Premium Member', 'priority' => 35, 'color' => '#10b981', 'description' => 'Premium membership privileges.'],
        'registered' => ['name' => 'Registered User', 'priority' => 30, 'color' => '#64748b', 'description' => 'Standard registered member.'],
        'guest' => ['name' => 'Guest', 'priority' => 0, 'color' => '#94a3b8', 'description' => 'Unauthenticated visitor.'],
        'suspended' => ['name' => 'Suspended User', 'priority' => 0, 'color' => '#6b7280', 'description' => 'Account restricted by moderation.'],
    ];

    /** @var array<string, array{name: string, group: string}> */
    private const PERMISSIONS = [
        'forum.view' => ['name' => 'View forums and topics', 'group' => 'Forum'],
        'forum.create_topic' => ['name' => 'Create topics', 'group' => 'Forum'],
        'forum.reply' => ['name' => 'Reply to topics', 'group' => 'Forum'],
        'forum.edit_own' => ['name' => 'Edit own posts', 'group' => 'Forum'],
        'forum.edit_any' => ['name' => 'Edit any post', 'group' => 'Forum'],
        'forum.delete_own' => ['name' => 'Delete own posts', 'group' => 'Forum'],
        'forum.delete_any' => ['name' => 'Delete any post', 'group' => 'Forum'],
        'forum.upload' => ['name' => 'Upload attachments', 'group' => 'Forum'],
        'forum.download' => ['name' => 'Download attachments', 'group' => 'Forum'],
        'forum.react' => ['name' => 'React to posts', 'group' => 'Forum'],
        'forum.vote' => ['name' => 'Vote in polls', 'group' => 'Forum'],
        'forum.create_poll' => ['name' => 'Create polls', 'group' => 'Forum'],
        'forum.view_password' => ['name' => 'Access password protected forums', 'group' => 'Forum'],
        'forum.view_private' => ['name' => 'Access private forums', 'group' => 'Forum'],
        'conversation.use' => ['name' => 'Use private conversations', 'group' => 'Community'],
        'conversation.group' => ['name' => 'Create group conversations', 'group' => 'Community'],
        'profile.edit' => ['name' => 'Edit profile', 'group' => 'Community'],
        'follow.users' => ['name' => 'Follow members', 'group' => 'Community'],
        'report.content' => ['name' => 'Report content', 'group' => 'Community'],
        'search.use' => ['name' => 'Use search', 'group' => 'Community'],
        'resource.download' => ['name' => 'Download resources', 'group' => 'Resources'],
        'resource.upload' => ['name' => 'Upload resources', 'group' => 'Resources'],
        'moderation.access' => ['name' => 'Access moderation panel', 'group' => 'Moderation'],
        'moderation.approve' => ['name' => 'Approve content', 'group' => 'Moderation'],
        'moderation.report_manage' => ['name' => 'Manage reports', 'group' => 'Moderation'],
        'moderation.warn' => ['name' => 'Warn members', 'group' => 'Moderation'],
        'moderation.ban' => ['name' => 'Suspend members', 'group' => 'Moderation'],
        'moderation.move_topic' => ['name' => 'Move, merge or split topics', 'group' => 'Moderation'],
        'moderation.delete_post' => ['name' => 'Delete posts', 'group' => 'Moderation'],
        'moderation.restore' => ['name' => 'Restore moderated content', 'group' => 'Moderation'],
        'admin.access' => ['name' => 'Access administration panel', 'group' => 'Administration'],
        'admin.users' => ['name' => 'Manage users', 'group' => 'Administration'],
        'admin.roles' => ['name' => 'Manage roles and permissions', 'group' => 'Administration'],
        'admin.forums' => ['name' => 'Manage categories and forums', 'group' => 'Administration'],
        'admin.content' => ['name' => 'Manage content', 'group' => 'Administration'],
        'admin.settings' => ['name' => 'Manage settings', 'group' => 'Administration'],
        'admin.plugins' => ['name' => 'Manage plugins', 'group' => 'Administration'],
        'admin.themes' => ['name' => 'Manage themes', 'group' => 'Administration'],
        'admin.languages' => ['name' => 'Manage languages and translations', 'group' => 'Administration'],
        'admin.widgets' => ['name' => 'Manage widgets', 'group' => 'Administration'],
        'admin.pages' => ['name' => 'Manage pages, menus and advertisements', 'group' => 'Administration'],
        'admin.reports' => ['name' => 'Access reports and moderation queue', 'group' => 'Administration'],
        'admin.payments' => ['name' => 'Manage payments and subscriptions', 'group' => 'Administration'],
        'admin.audit' => ['name' => 'View audit logs', 'group' => 'Administration'],
        'admin.backups' => ['name' => 'Manage backups', 'group' => 'Administration'],
        'admin.maintenance' => ['name' => 'Run maintenance tasks', 'group' => 'Administration'],
        'api.access' => ['name' => 'Use the REST API', 'group' => 'API'],
    ];

    public function run(array $site = []): void
    {
        $this->seedRoles();
        $this->seedPermissions();
        $this->seedRolePermissions();
        $this->seedLanguages($site['locale'] ?? 'es');
        $this->seedSettings($site);
        $this->seedThemes();
        $this->seedReactions();
        $this->seedWidgets();
        $this->seedBadges();
        $this->seedStructure($site['locale'] ?? 'es');
        $this->seedMenus($site['locale'] ?? 'es');
        $this->seedPages();
        $this->seedPlans();
        $this->seedPlugins();
    }

    private function seedRoles(): void
    {
        foreach (self::ROLES as $slug => $role) {
            $existing = $this->id('roles', 'slug', $slug);

            if ($existing === null) {
                $statement = $this->pdo->prepare(
                    'INSERT INTO roles (name, slug, description, is_system, priority, color, created_at)
                     VALUES (?, ?, ?, 1, ?, ?, ?)'
                );
                $statement->execute([$role['name'], $slug, $role['description'], $role['priority'], $role['color'], $this->now()]);
            }
        }
    }

    private function seedPermissions(): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO permissions (slug, name, group_name, description, created_at)
             VALUES (?, ?, ?, NULL, ?)
             ON DUPLICATE KEY UPDATE name = VALUES(name), group_name = VALUES(group_name)'
        );

        foreach (self::PERMISSIONS as $slug => $permission) {
            $statement->execute([$slug, $permission['name'], $permission['group'], $this->now()]);
        }
    }

    private function seedRolePermissions(): void
    {
        $all = array_keys(self::PERMISSIONS);

        $community = [
            'forum.view', 'forum.create_topic', 'forum.reply', 'forum.edit_own', 'forum.delete_own',
            'forum.upload', 'forum.download', 'forum.react', 'forum.vote', 'forum.create_poll',
            'conversation.use', 'profile.edit', 'follow.users', 'report.content', 'search.use',
            'resource.download', 'api.access',
        ];

        $moderator = array_merge($community, [
            'forum.edit_any', 'forum.delete_any', 'forum.view_password', 'forum.view_private',
            'moderation.access', 'moderation.approve', 'moderation.report_manage',
            'moderation.warn', 'moderation.ban', 'moderation.move_topic',
            'moderation.delete_post', 'moderation.restore', 'admin.reports',
        ]);

        $categoryModerator = array_merge($community, [
            'forum.edit_any', 'forum.delete_any', 'forum.view_password', 'forum.view_private',
            'moderation.access', 'moderation.approve', 'moderation.report_manage',
            'moderation.move_topic', 'moderation.delete_post',
        ]);

        $map = [
            'superadministrator' => $all,
            'administrator' => $all,
            'moderator_global' => $moderator,
            'moderator_category' => $categoryModerator,
            'verified' => $community,
            'vip' => array_merge($community, ['resource.upload', 'conversation.group']),
            'premium' => array_merge($community, ['resource.upload', 'conversation.group']),
            'registered' => $community,
            'guest' => ['forum.view', 'search.use'],
            'suspended' => [],
        ];

        $delete = $this->pdo->prepare('DELETE FROM role_permissions WHERE role_id = ?');
        $insert = $this->pdo->prepare(
            'INSERT INTO role_permissions (role_id, permission_id)
             SELECT ?, id FROM permissions WHERE slug = ?'
        );

        foreach ($map as $roleSlug => $permissions) {
            $roleId = $this->id('roles', 'slug', $roleSlug);

            if ($roleId === null) {
                continue;
            }

            $delete->execute([$roleId]);

            foreach (array_unique($permissions) as $permission) {
                $insert->execute([$roleId, $permission]);
            }
        }
    }

    private function seedLanguages(string $defaultLocale): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO languages (code, name, native_name, direction, is_active, is_default, version, updated_at)
             VALUES (?, ?, ?, ?, 1, ?, ?, ?)
             ON DUPLICATE KEY UPDATE name = VALUES(name), native_name = VALUES(native_name), updated_at = VALUES(updated_at)'
        );
        $statement->execute(['es', 'Spanish', 'Español', 'ltr', $defaultLocale === 'es' ? 1 : 0, '1.0.0', $this->now()]);
        $statement->execute(['en', 'English', 'English', 'ltr', $defaultLocale === 'en' ? 1 : 0, '1.0.0', $this->now()]);
    }

    private function seedSettings(array $site): void
    {
        $defaults = [
            ['site.name', $site['name'] ?? 'NexusForum', 'string'],
            ['site.tagline', $site['tagline'] ?? (($site['locale'] ?? 'es') === 'en' ? 'Community of ideas' : 'Comunidad, conocimiento y conversación'), 'string'],
            ['site.description', $site['description'] ?? '', 'string'],
            ['site.logo', '', 'string'],
            ['site.favicon', '', 'string'],
            ['site.timezone', $site['timezone'] ?? 'UTC', 'string'],
            ['site.locale', $site['locale'] ?? 'es', 'string'],
            ['site.theme', 'modern-light', 'string'],
            ['site.color_mode', 'auto', 'string'],
            ['site.registration_enabled', $site['registration_enabled'] ?? true, 'bool'],
            ['site.email_verification', $site['email_verification'] ?? true, 'bool'],
            ['site.approval_required', false, 'bool'],
            ['site.invite_only', false, 'bool'],
            ['site.guest_role_id', (string) ($this->id('roles', 'slug', 'guest') ?? 9), 'int'],
            ['site.maintenance', false, 'bool'],
            ['site.maintenance_message', 'Volvemos en breve. Gracias por tu paciencia.', 'string'],
            ['site.installed_at', $this->now(), 'string'],
            ['seo.title_suffix', '', 'string'],
            ['seo.meta_description', '', 'string'],
            ['seo.robots', 'index,follow', 'string'],
            ['seo.sitemap_enabled', true, 'bool'],
            ['seo.og_image', '', 'string'],
            ['features.reactions', true, 'bool'],
            ['features.polls', true, 'bool'],
            ['features.private_messages', true, 'bool'],
            ['features.search', true, 'bool'],
            ['features.gamification', true, 'bool'],
            ['features.resources', true, 'bool'],
            ['features.social_login', false, 'bool'],
            ['features.api', true, 'bool'],
            ['features.registration', true, 'bool'],
            ['spam.captcha', 'none', 'string'],
            ['spam.require_approval_first_post', false, 'bool'],
            ['spam.min_account_age_minutes', 0, 'int'],
            ['spam.max_links_new_users', 2, 'int'],
            ['uploads.max_size_mb', 10, 'int'],
            ['uploads.image_max_width', 3840, 'int'],
            ['notifications.default_email', true, 'bool'],
            ['avatar.max_size_kb', 2048, 'int'],
            ['api.rate_limit', 60, 'int'],
            ['security.force_https', false, 'bool'],
            ['security.allow_registration', true, 'bool'],
            ['theme.active', 'modern-light', 'string'],
        ];

        $statement = $this->pdo->prepare(
            'INSERT INTO settings (setting_key, value, type, group_name, updated_at)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE type = VALUES(type), group_name = VALUES(group_name)'
        );

        foreach ($defaults as [$key, $value, $type]) {
            $group = explode('.', $key)[0];
            $stored = is_bool($value) ? ($value ? '1' : '0') : (string) $value;
            $statement->execute([$key, $stored, $type, $group, $this->now()]);
        }
    }

    private function seedThemes(): void
    {
        $themes = [
            ['modern-light', 'Modern Light', 'A crisp, modern light interface.', 1],
            ['modern-dark', 'Modern Dark', 'A deep, comfortable dark interface.', 0],
            ['classic-community', 'Classic Community', 'A traditional forum layout with a familiar feel.', 0],
        ];

        $statement = $this->pdo->prepare(
            'INSERT INTO themes (theme_id, name, version, author, description, status, is_default, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE name = VALUES(name), status = VALUES(status)'
        );

        foreach ($themes as [$id, $name, $description, $default]) {
            $statement->execute([$id, $name, '1.0.0', 'NexusForum', $description, 'active', $default, $this->now()]);
        }
    }

    private function seedReactions(): void
    {
        $reactions = [
            ['like', 'Me gusta', 'fa-solid fa-thumbs-up', '#3b82f6', 1],
            ['love', 'Me encanta', 'fa-solid fa-heart', '#ef4444', 2],
            ['funny', 'Me divierte', 'fa-solid fa-face-laugh', '#f59e0b', 1],
            ['wow', 'Me sorprende', 'fa-solid fa-face-surprise', '#8b5cf6', 1],
            ['sad', 'Me entristece', 'fa-solid fa-face-sad-tear', '#06b6d4', 0],
            ['angry', 'Me enfada', 'fa-solid fa-face-angry', '#dc2626', -1],
            ['thanks', 'Gracias', 'fa-solid fa-hands-praying', '#10b981', 2],
            ['useful', 'Útil', 'fa-solid fa-lightbulb', '#eab308', 3],
        ];

        $statement = $this->pdo->prepare(
            'INSERT INTO reaction_types (slug, name, icon, color, points, is_active, position, created_at)
             VALUES (?, ?, ?, ?, ?, 1, ?, ?)
             ON DUPLICATE KEY UPDATE name = VALUES(name), icon = VALUES(icon), color = VALUES(color), points = VALUES(points)'
        );

        foreach ($reactions as $position => [$slug, $name, $icon, $color, $points]) {
            $statement->execute([$slug, $name, $icon, $color, $points, $position, $this->now()]);
        }
    }

    private function seedWidgets(): void
    {
        if ($this->count('widgets') > 0) {
            return;
        }

        $widgets = [
            ['stats', 'Estadísticas de la comunidad', 'sidebar_right', 10, 1],
            ['latest_topics', 'Últimos temas', 'sidebar_right', 20, 1],
            ['online_users', 'Usuarios conectados', 'sidebar_right', 30, 1],
            ['latest_posts', 'Últimas respuestas', 'sidebar_right', 40, 0],
            ['top_reputation', 'Ranking de reputación', 'sidebar_right', 50, 0],
            ['new_members', 'Nuevos miembros', 'sidebar_right', 60, 1],
            ['popular_tags', 'Etiquetas populares', 'sidebar_right', 70, 0],
            ['quick_links', 'Enlaces rápidos', 'sidebar_right', 80, 1],
        ];

        $statement = $this->pdo->prepare(
            'INSERT INTO widgets (widget_key, name, position, settings, visibility, is_active, sort_order, cache_ttl, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, 300, ?)'
        );

        foreach ($widgets as [$key, $name, $position, $order, $active]) {
            $statement->execute([
                $key,
                $name,
                $position,
                json_encode(['title' => $name, 'limit' => 5], JSON_UNESCAPED_UNICODE),
                json_encode(['pages' => ['home', 'forum'], 'roles' => []], JSON_UNESCAPED_UNICODE),
                $active,
                $order,
                $this->now(),
            ]);
        }
    }

    private function seedBadges(): void
    {
        $badges = [
            ['first-post', 'Primer mensaje', 'Publicaste tu primer mensaje.', 'fa-solid fa-pen-nib', '#3b82f6', 'posts', 1, 5],
            ['first-reaction', 'Reacción recibida', 'Recibiste tu primera reacción.', 'fa-solid fa-heart', '#ef4444', 'reactions_received', 1, 5],
            ['ten-topics', 'Conversador', 'Creaste 10 temas.', 'fa-solid fa-comments', '#8b5cf6', 'topics', 10, 25],
            ['hundred-posts', 'Veterano', 'Publicaste 100 mensajes.', 'fa-solid fa-medal', '#f59e0b', 'posts', 100, 100],
            ['helpful', 'Servicial', 'Conseguiste 10 soluciones aceptadas.', 'fa-solid fa-bullseye', '#10b981', 'solutions', 10, 60],
        ];

        $statement = $this->pdo->prepare(
            'INSERT INTO badges (name, slug, description, icon, color, requirement_type, requirement_value, points, is_active, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)
             ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), icon = VALUES(icon)'
        );

        foreach ($badges as [$slug, $name, $description, $icon, $color, $type, $value, $points]) {
            $statement->execute([$name, $slug, $description, $icon, $color, $type, $value, $points, $this->now()]);
        }
    }

    private function seedStructure(string $locale): void
    {
        $categoryName = $locale === 'en' ? 'General Community' : 'Comunidad general';
        $categoryId = $this->id('categories', 'slug', 'general');

        if ($categoryId === null) {
            $statement = $this->pdo->prepare(
                'INSERT INTO categories (name, slug, description, icon, color, position, is_visible, created_at)
                 VALUES (?, ?, ?, ?, ?, 0, 1, ?)'
            );
            $statement->execute([
                $categoryName,
                'general',
                $locale === 'en' ? 'Welcome to the community. Start here.' : 'Bienvenido a la comunidad. Empieza aquí.',
                'fa-solid fa-comments',
                '#6366f1',
                $this->now(),
            ]);
            $categoryId = (int) $this->pdo->lastInsertId();
        }

        $forums = $locale === 'en'
            ? [
                ['announcements', 'Announcements', 'Official news and updates.', 'announcements', 1, 0, 'fa-solid fa-bullhorn'],
                ['general-discussion', 'General Discussion', 'Talk about anything with the community.', 'discussion', 0, 1, 'fa-solid fa-comments'],
                ['help-support', 'Help & Support', 'Ask questions and get help from the community.', 'support', 0, 2, 'fa-solid fa-circle-question'],
                ['feedback', 'Feedback & Suggestions', 'Tell us how we can improve.', 'suggestions', 0, 3, 'fa-solid fa-lightbulb'],
            ]
            : [
                ['announcements', 'Anuncios', 'Noticias y actualizaciones oficiales.', 'announcements', 1, 0, 'fa-solid fa-bullhorn'],
                ['general-discussion', 'Discusión general', 'Habla de cualquier tema con la comunidad.', 'discussion', 0, 1, 'fa-solid fa-comments'],
                ['help-support', 'Ayuda y soporte', 'Haz preguntas y recibe ayuda de la comunidad.', 'support', 0, 2, 'fa-solid fa-circle-question'],
                ['feedback', 'Sugerencias', 'Cuéntanos cómo podemos mejorar.', 'suggestions', 0, 3, 'fa-solid fa-lightbulb'],
            ];

        $statement = $this->pdo->prepare(
            'INSERT INTO forums (category_id, name, slug, description, icon, type, is_read_only, position, is_visible, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)
             ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), icon = VALUES(icon)'
        );

        foreach ($forums as [$slug, $name, $description, $type, $readOnly, $position, $icon]) {
            $statement->execute([$categoryId, $name, $slug, $description, $icon, $type, $readOnly, $position, $this->now()]);
        }

        $prefixExists = $this->pdo->prepare('SELECT COUNT(*) FROM topic_prefixes WHERE forum_id IS NULL AND slug = ?');
        $prefixExists->execute(['question']);

        if ((int) $prefixExists->fetchColumn() === 0) {
            $prefixStatement = $this->pdo->prepare(
                'INSERT INTO topic_prefixes (forum_id, name, slug, color, position, created_at)
                 VALUES (NULL, ?, ?, ?, ?, ?)'
            );
            $prefixStatement->execute([$locale === 'en' ? 'Question' : 'Pregunta', 'question', '#3b82f6', 0, $this->now()]);
        }
    }

    private function seedMenus(string $locale): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO menus (menu_key, name, created_at) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE name = VALUES(name)'
        );
        $statement->execute(['header', 'Header', $this->now()]);
        $statement->execute(['footer', 'Footer', $this->now()]);
        $statement->execute(['legal', 'Legal', $this->now()]);

        $headerId = $this->id('menus', 'menu_key', 'header');
        $footerId = $this->id('menus', 'menu_key', 'footer');

        if ($headerId === null || $footerId === null) {
            return;
        }

        $labels = $locale === 'en'
            ? [['Forum', '/'], ['Members', '/members'], ['Search', '/search']]
            : [['Foro', '/'], ['Miembros', '/members'], ['Buscar', '/search']];

        $this->insertMenuItems($headerId, $labels);
        $this->insertMenuItems($footerId, [
            ['terms-of-service', '/pages/terms-of-service'],
            ['privacy-policy', '/pages/privacy-policy'],
            ['cookie-policy', '/pages/cookie-policy'],
            ['rules', '/pages/rules'],
        ]);
    }

    private function insertMenuItems(int $menuId, array $items): void
    {
        $exists = $this->pdo->prepare('SELECT COUNT(*) FROM menu_items WHERE menu_id = ? AND url = ?');
        $insert = $this->pdo->prepare(
            'INSERT INTO menu_items (menu_id, label, url, sort_order, is_active) VALUES (?, ?, ?, ?, 1)'
        );

        foreach ($items as $position => [$label, $url]) {
            $exists->execute([$menuId, $url]);

            if ((int) $exists->fetchColumn() === 0) {
                $insert->execute([$menuId, $label, $url, $position]);
            }
        }
    }

    private function seedPages(): void
    {
        $pages = [
            ['terms-of-service', 'Terms of Service', 'Términos y condiciones', $this->legalContent('terms', 'en'), $this->legalContent('terms', 'es')],
            ['privacy-policy', 'Privacy Policy', 'Política de privacidad', $this->legalContent('privacy', 'en'), $this->legalContent('privacy', 'es')],
            ['cookie-policy', 'Cookie Policy', 'Política de cookies', $this->legalContent('cookies', 'en'), $this->legalContent('cookies', 'es')],
            ['rules', 'Community Rules', 'Normas de la comunidad', $this->legalContent('rules', 'en'), $this->legalContent('rules', 'es')],
        ];

        $statement = $this->pdo->prepare(
            'INSERT INTO pages (slug, title, excerpt, content, meta_title, meta_description, template, status, locale, is_system, published_at, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)'
        );

        foreach ($pages as [$slug, $titleEn, $titleEs, $contentEn, $contentEs]) {
            foreach ([['en', $titleEn, $contentEn], ['es', $titleEs, $contentEs]] as [$locale, $title, $content]) {
                $exists = $this->pdo->prepare('SELECT COUNT(*) FROM pages WHERE slug = ? AND locale = ?');
                $exists->execute([$slug, $locale]);

                if ((int) $exists->fetchColumn() > 0) {
                    continue;
                }

                $statement->execute([
                    $slug,
                    $title,
                    $locale === 'en' ? 'Legal information for this community.' : 'Información legal de esta comunidad.',
                    $content,
                    $title,
                    $locale === 'en' ? 'Legal information for this community.' : 'Información legal de esta comunidad.',
                    'legal',
                    'published',
                    $locale,
                    $this->now(),
                    $this->now(),
                ]);
            }
        }
    }

    private function seedPlugins(): void
    {
        $manifestPath = base_path('plugins/ExamplePlugin/plugin.json');
        $manifest = is_file($manifestPath) ? json_decode((string) file_get_contents($manifestPath), true) : null;

        if (!is_array($manifest) || empty($manifest['id'])) {
            return;
        }

        $exists = $this->pdo->prepare('SELECT COUNT(*) FROM plugins WHERE plugin_id = ?');
        $exists->execute([$manifest['id']]);

        if ((int) $exists->fetchColumn() === 0) {
            $this->pdo->prepare(
                'INSERT INTO plugins (plugin_id, name, version, author, description, entry, status, manifest, installed_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $manifest['id'],
                $manifest['name'] ?? $manifest['id'],
                $manifest['version'] ?? '1.0.0',
                $manifest['author'] ?? '',
                $manifest['description'] ?? '',
                $manifest['entry'] ?? 'Plugin.php',
                'inactive',
                json_encode($manifest, JSON_UNESCAPED_UNICODE),
                $this->now(),
            ]);
        }
    }

    private function seedPlans(): void
    {        $vipRole = $this->id('roles', 'slug', 'vip');
        $premiumRole = $this->id('roles', 'slug', 'premium');

        $statement = $this->pdo->prepare(
            'INSERT INTO subscription_plans (name, slug, description, price_cents, currency, billing_interval, role_id, features, is_active, position, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)
             ON DUPLICATE KEY UPDATE name = VALUES(name)'
        );
        $statement->execute(['VIP', 'vip-monthly', 'VIP membership with extra benefits.', 500, 'USD', 'month', $vipRole, json_encode(['badge' => 'vip', 'no_ads' => true]), 0, $this->now()]);
        $statement->execute(['Premium', 'premium-annual', 'Premium annual membership.', 5000, 'USD', 'year', $premiumRole, json_encode(['badge' => 'premium', 'no_ads' => true]), 1, $this->now()]);
    }

    private function legalContent(string $type, string $locale): string
    {
        $en = [
            'terms' => '<h2>Terms of Service</h2><p>By accessing this community you agree to these terms. You are responsible for the content you publish and for keeping your account credentials secure.</p><p>We may suspend or terminate accounts that violate the community rules, applicable law, or the rights of others. Content you publish remains yours, but you grant us a non-exclusive license to display and moderate it within the service.</p><p>This is a default template. Replace it with terms reviewed for your jurisdiction before going live.</p>',
            'privacy' => '<h2>Privacy Policy</h2><p>We process account data to operate the community: username, email address, authentication data, preferences, and activity needed to deliver the service. We do not sell personal data.</p><p>You can export your data and request deletion from your account settings, subject to legal retention obligations. Security-sensitive data such as password hashes is never logged or exposed.</p><p>This is a default template. Adapt it to your jurisdiction and actual data practices before going live.</p>',
            'cookies' => '<h2>Cookie Policy</h2><p>We use strictly necessary cookies for authentication, session security, CSRF protection and language preference. Non-essential analytics or marketing cookies are only enabled with your consent.</p><p>You can change your consent preferences at any time. This is a default template and must be adapted to the services you actually use.</p>',
            'rules' => '<h2>Community Rules</h2><ul><li>Be respectful. Harassment, hate speech and threats are not allowed.</li><li>No spam, plagiarism, excessive self-promotion or misleading content.</li><li>Do not post illegal content or links to it.</li><li>Respect privacy: do not share personal information about others without permission.</li><li>Use the appropriate forum and tag your topics accurately.</li><li>Follow moderator instructions. Appeals can be submitted through the moderation system.</li></ul>',
        ];

        $es = [
            'terms' => '<h2>Términos y condiciones</h2><p>Al acceder a esta comunidad aceptas estos términos. Eres responsable del contenido que publicas y de mantener seguras las credenciales de tu cuenta.</p><p>Podemos suspender o cancelar cuentas que infrinjan las normas, la ley aplicable o los derechos de terceros. El contenido que publicas sigue siendo tuyo, pero nos concedes una licencia no exclusiva para mostrarlo y moderarlo dentro del servicio.</p><p>Esta es una plantilla predeterminada. Sustitúyela por términos revisados para tu jurisdicción antes de publicar.</p>',
            'privacy' => '<h2>Política de privacidad</h2><p>Tratamos datos de cuenta para operar la comunidad: nombre de usuario, correo electrónico, datos de autenticación, preferencias y actividad necesaria para prestar el servicio. No vendemos datos personales.</p><p>Puedes exportar tus datos y solicitar la eliminación desde la configuración de tu cuenta, sin perjuicio de las obligaciones legales de conservación. Los datos sensibles, como los hashes de contraseña, nunca se registran ni se exponen.</p><p>Esta es una plantilla predeterminada. Adáptala a tu jurisdicción y a tus prácticas reales antes de publicar.</p>',
            'cookies' => '<h2>Política de cookies</h2><p>Usamos cookies estrictamente necesarias para autenticación, seguridad de sesión, protección CSRF y preferencia de idioma. Las cookies no esenciales de analítica o marketing solo se activan con tu consentimiento.</p><p>Puedes cambiar tus preferencias de consentimiento en cualquier momento. Esta es una plantilla predeterminada que debe adaptarse a los servicios que realmente uses.</p>',
            'rules' => '<h2>Normas de la comunidad</h2><ul><li>Sé respetuoso. No se permite el acoso, el discurso de odio ni las amenazas.</li><li>No se permite spam, plagio, autopromoción excesiva ni contenido engañoso.</li><li>No publiques contenido ilegal ni enlaces a él.</li><li>Respeta la privacidad: no compartas datos personales de terceros sin permiso.</li><li>Usa el foro adecuado y etiqueta tus temas correctamente.</li><li>Sigue las indicaciones de moderación. Las apelaciones pueden presentarse mediante el sistema de moderación.</li></ul>',
        ];

        return $locale === 'en' ? ($en[$type] ?? '') : ($es[$type] ?? '');
    }
}
