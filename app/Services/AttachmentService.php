<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Core\Request;
use Throwable;

class AttachmentService
{
    public function __construct(
        private readonly Database $db,
        private readonly FileStorage $storage,
        private readonly Logger $logger
    ) {
    }

    /**
     * Stores up to five attachments linked to a post. Invalid files are
     * logged and skipped so a successful post is never lost.
     *
     * @return array<int, int> attachment ids
     */
    public function attachToPost(Request $request, int $postId, array $user, array $forum): array
    {
        if (!can('forum.upload', ['forum_id' => (int) $forum['id'], 'category_id' => (int) ($forum['category_id'] ?? 0)])) {
            return [];
        }

        $raw = $request->file('attachments');

        if ($raw === []) {
            return [];
        }

        $files = $this->normalize($raw);
        $ids = [];

        foreach (array_slice($files, 0, 5) as $file) {
            if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                continue;
            }

            try {
                $stored = $this->storage->storeUploadedFile($file, 'attachments');

                $ids[] = $this->db->insert('attachments', [
                    'attachable_type' => 'post',
                    'attachable_id' => $postId,
                    'user_id' => (int) $user['id'],
                    'filename' => $stored['original_name'],
                    'stored_name' => $stored['stored_name'],
                    'path' => $stored['path'],
                    'mime_type' => $stored['mime'],
                    'size' => $stored['size'],
                    'hash' => $stored['hash'] !== '' ? $stored['hash'] : null,
                    'is_image' => $stored['is_image'] ? 1 : 0,
                    'width' => $stored['width'],
                    'height' => $stored['height'],
                    'created_at' => utc_now(),
                ]);
            } catch (Throwable $exception) {
                $this->logger->warning('Attachment rejected: {message}', ['message' => $exception->getMessage()]);
            }
        }

        return $ids;
    }

    /**
     * Normalizes both flat and nested $_FILES structures.
     *
     * @return array<int, array<string, mixed>>
     */
    private function normalize(array $files): array
    {
        if (isset($files['name']) && is_string($files['name'])) {
            return [[
                'name' => $files['name'],
                'type' => $files['type'] ?? '',
                'tmp_name' => $files['tmp_name'] ?? '',
                'error' => $files['error'] ?? UPLOAD_ERR_NO_FILE,
                'size' => $files['size'] ?? 0,
            ]];
        }

        $normalized = [];
        $count = is_array($files['name'] ?? null) ? count($files['name']) : 0;

        for ($i = 0; $i < $count; $i++) {
            $normalized[] = [
                'name' => $files['name'][$i] ?? '',
                'type' => $files['type'][$i] ?? '',
                'tmp_name' => $files['tmp_name'][$i] ?? '',
                'error' => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size' => $files['size'][$i] ?? 0,
            ];
        }

        return $normalized;
    }
}
