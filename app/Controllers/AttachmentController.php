<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Gate;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Repositories\ForumRepository;
use App\Services\FileStorage;

class AttachmentController extends Controller
{
    public function download(Request $request): Response
    {
        $attachment = $this->container->make(Database::class)->first(
            'SELECT * FROM attachments WHERE id = ?',
            [(int) $request->routeParam('id')]
        );

        if ($attachment === null) {
            throw new NotFoundException();
        }

        if ($attachment['attachable_type'] === 'post') {
            $post = $this->container->make(Database::class)->first(
                'SELECT p.topic_id, t.forum_id, t.is_approved, t.deleted_at AS topic_deleted
                 FROM posts p JOIN topics t ON t.id = p.topic_id WHERE p.id = ?',
                [(int) $attachment['attachable_id']]
            );

            if ($post === null || $post['topic_deleted'] !== null) {
                throw new NotFoundException();
            }

            $forum = $this->container->make(ForumRepository::class)->find((int) $post['forum_id']);

            if ($forum === null || !$this->container->make(ForumRepository::class)->canView($forum)) {
                throw new ForbiddenException();
            }

            if (!$this->container->make(Gate::class)->allows('forum.download', [
                'forum_id' => (int) $forum['id'],
                'category_id' => (int) $forum['category_id'],
            ])) {
                throw new ForbiddenException();
            }
        }

        $storage = $this->container->make(FileStorage::class);
        $path = $storage->absolutePath((string) $attachment['path']);

        if ($path === null) {
            throw new NotFoundException(__('uploads.not_found'));
        }

        $this->container->make(Database::class)->execute(
            'UPDATE attachments SET download_count = download_count + 1 WHERE id = ?',
            [(int) $attachment['id']]
        );

        $filename = preg_replace('/[\r\n"]/', '', (string) $attachment['filename']) ?: 'file';

        return (new Response((string) file_get_contents($path), 200, [
            'Content-Type' => (string) $attachment['mime_type'],
            'Content-Length' => (string) filesize($path),
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]));
    }
}
