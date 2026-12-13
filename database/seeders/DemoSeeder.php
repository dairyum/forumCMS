<?php

declare(strict_types=1);

namespace App\Database\Seeders;

final class DemoSeeder extends Seeder
{
    public function run(int $adminUserId, string $locale = 'es'): void
    {
        $forumId = $this->id('forums', 'slug', 'general-discussion');

        if ($forumId === null) {
            return;
        }

        $users = $this->demoUsers();
        $authorId = $adminUserId;

        $title = $locale === 'en' ? 'Welcome to NexusForum' : 'Bienvenido a NexusForum';
        $slug = 'welcome-to-nexusforum';

        $existing = $this->pdo->prepare('SELECT id FROM topics WHERE slug = ? LIMIT 1');
        $existing->execute([$slug]);
        $topicId = $existing->fetchColumn();

        if ($topicId === false) {
            $content = $locale === 'en'
                ? '<p>Welcome to your new community. This is a demonstration topic created during installation.</p><h2>What can you do now?</h2><ul><li>Create categories and forums from the administration panel.</li><li>Invite your first members and configure registration options.</li><li>Publish community rules and review your legal pages.</li><li>Enable email verification and SMTP before opening registration.</li></ul><blockquote><p>Tip: remove the demonstration data when you are ready to launch.</p></blockquote><p>Thanks for choosing NexusForum CMS.</p>'
                : '<p>Bienvenido a tu nueva comunidad. Este es un tema de demostración creado durante la instalación.</p><h2>¿Qué puedes hacer ahora?</h2><ul><li>Crear categorías y foros desde el panel de administración.</li><li>Invitar a tus primeros miembros y configurar el registro.</li><li>Publicar las normas de la comunidad y revisar tus páginas legales.</li><li>Activar la verificación de correo y SMTP antes de abrir el registro.</li></ul><blockquote><p>Consejo: elimina los datos de demostración cuando estés listo para lanzar.</p></blockquote><p>Gracias por elegir NexusForum CMS.</p>';

            $plain = trim(strip_tags($content));
            $now = $this->now();

            $statement = $this->pdo->prepare(
                'INSERT INTO topics (forum_id, user_id, title, slug, type, status, is_approved, posts_count, views_count, participants_count, last_post_at, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, 1, 1, 0, 2, ?, ?, ?)'
            );
            $statement->execute([$forumId, $authorId, $title, $slug, 'normal', 'open', $now, $now, $now]);
            $topicId = (int) $this->pdo->lastInsertId();

            $post = $this->pdo->prepare(
                'INSERT INTO posts (topic_id, user_id, content, content_plain, is_approved, position, created_at)
                 VALUES (?, ?, ?, ?, 1, 1, ?)'
            );
            $post->execute([$topicId, $authorId, $content, $plain, $now]);
            $postId = (int) $this->pdo->lastInsertId();

            $this->pdo->prepare('UPDATE topics SET first_post_id = ?, last_post_id = ? WHERE id = ?')
                ->execute([$postId, $postId, $topicId]);

            $reply = $locale === 'en'
                ? '<p>This is an example reply. Use the editor to format text, quote messages and mention members with <strong>@username</strong>.</p>'
                : '<p>Esta es una respuesta de ejemplo. Usa el editor para dar formato, citar mensajes y mencionar miembros con <strong>@usuario</strong>.</p>';

            $replyUserId = $users[0] ?? $authorId;
            $post->execute([$topicId, $replyUserId, $reply, trim(strip_tags($reply)), $now]);

            $this->pdo->prepare(
                'UPDATE topics SET posts_count = 2, last_post_id = ?, last_post_at = ?, participants_count = 2 WHERE id = ?'
            )->execute([(int) $this->pdo->lastInsertId(), $now, $topicId]);

            $this->pdo->prepare(
                'UPDATE forums SET topics_count = topics_count + 1, posts_count = posts_count + 2,
                    last_topic_id = ?, last_post_at = ? WHERE id = ?'
            )->execute([$topicId, $now, $forumId]);
        }

        $tagNames = $locale === 'en'
            ? ['welcome', 'getting-started', 'community']
            : ['bienvenida', 'primeros-pasos', 'comunidad'];

        foreach ($tagNames as $name) {
            $slugTag = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name) ?? $name);
            $this->pdo->prepare(
                'INSERT INTO tags (name, slug, uses_count, created_at) VALUES (?, ?, 0, ?)
                 ON DUPLICATE KEY UPDATE name = VALUES(name)'
            )->execute([$name, $slugTag, $this->now()]);

            $tagId = $this->id('tags', 'slug', $slugTag);

            if ($tagId !== null && $topicId !== false) {
                $this->pdo->prepare(
                    'INSERT IGNORE INTO topic_tags (topic_id, tag_id) VALUES (?, ?)'
                )->execute([(int) $topicId, $tagId]);
            }
        }
    }

    /** @return array<int, int> */
    private function demoUsers(): array
    {
        $virtual = [
            ['Lumen', 'lumen@example.invalid'],
            ['Nova', 'nova@example.invalid'],
        ];

        $roleId = $this->id('roles', 'slug', 'registered');
        $ids = [];

        foreach ($virtual as [$name, $email]) {
            $statement = $this->pdo->prepare('SELECT id FROM users WHERE email = ?');
            $statement->execute([$email]);
            $id = $statement->fetchColumn();

            if ($id === false) {
                $insert = $this->pdo->prepare(
                    'INSERT INTO users (username, email, password_hash, display_name, role_id, status, email_verified_at, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $insert->execute([
                    strtolower($name),
                    $email,
                    password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
                    $name,
                    $roleId,
                    'active',
                    $this->now(),
                    $this->now(),
                ]);
                $ids[] = (int) $this->pdo->lastInsertId();
            } else {
                $ids[] = (int) $id;
            }
        }

        return $ids;
    }
}
