<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class ReportService
{
    public function __construct(private readonly Database $db)
    {
    }

    /**
     * @param array<int, string> $allowedTypes
     */
    public function create(array $user, string $contentType, int $contentId, string $reason, string $details = ''): bool
    {
        $allowedTypes = ['post', 'topic', 'profile', 'message', 'resource'];
        $allowedReasons = ['spam', 'abuse', 'illegal', 'offtopic', 'other'];

        if (!in_array($contentType, $allowedTypes, true) || !in_array($reason, $allowedReasons, true) || $contentId <= 0) {
            return false;
        }

        $exists = (int) $this->db->scalar(
            'SELECT COUNT(*) FROM reports WHERE reporter_id = ? AND content_type = ? AND content_id = ? AND status IN (?, ?)',
            [(int) $user['id'], $contentType, $contentId, 'open', 'in_review']
        );

        if ($exists > 0) {
            return false;
        }

        $this->db->insert('reports', [
            'reporter_id' => (int) $user['id'],
            'content_type' => $contentType,
            'content_id' => $contentId,
            'reason' => $reason,
            'details' => $details !== '' ? mb_substr($details, 0, 2000) : null,
            'status' => 'open',
            'created_at' => utc_now(),
        ]);

        return true;
    }

    public function resolve(int $reportId, array $moderator, string $status, string $note): bool
    {
        if (!in_array($status, ['resolved', 'rejected', 'in_review'], true)) {
            return false;
        }

        return $this->db->execute(
            'UPDATE reports SET status = ?, resolved_by = ?, resolution_note = ?, resolved_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP()
             WHERE id = ?',
            [$status, (int) $moderator['id'], mb_substr($note, 0, 2000), $reportId]
        ) > 0;
    }
}
