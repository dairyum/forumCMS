<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Response;

class AuditController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('admin.audit');
        $db = $this->container->make(Database::class);
        $action = trim((string) $request->query('action', ''));
        $where = '1=1';
        $bindings = [];

        if ($action !== '') {
            $where .= ' AND a.action LIKE ?';
            $bindings[] = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $action) . '%';
        }

        $total = (int) $db->scalar('SELECT COUNT(*) FROM audit_logs a WHERE ' . $where, $bindings);
        $paginator = Paginator::fromRequest($request, $total, 40);

        $logs = $db->select(
            'SELECT a.*, u.username, u.display_name
             FROM audit_logs a LEFT JOIN users u ON u.id = a.admin_id
             WHERE ' . $where . '
             ORDER BY a.id DESC
             LIMIT ' . $paginator->perPage . ' OFFSET ' . $paginator->offset(),
            $bindings
        );

        return $this->view('admin.audit', [
            'title' => __('admin.audit_log'),
            'logs' => $logs,
            'paginator' => $paginator,
            'action' => $action,
            'activePage' => 'admin.audit',
        ]);
    }
}
