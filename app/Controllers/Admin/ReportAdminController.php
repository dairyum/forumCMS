<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\ReportService;

class ReportAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('admin.reports');
        $db = $this->container->make(Database::class);
        $status = (string) $request->query('status', 'open');
        $where = in_array($status, ['open', 'in_review', 'resolved', 'rejected'], true) ? 'r.status = ?' : '1=1';
        $bindings = $status !== 'all' ? [$status] : [];
        $total = (int) $db->scalar('SELECT COUNT(*) FROM reports r WHERE ' . $where, $bindings);
        $paginator = Paginator::fromRequest($request, $total, 25);

        $reports = $db->select(
            'SELECT r.*, u.username AS reporter_name, u.display_name AS reporter_display, u.avatar_path AS reporter_avatar,
                    m.username AS moderator_name
             FROM reports r
             LEFT JOIN users u ON u.id = r.reporter_id
             LEFT JOIN users m ON m.id = r.resolved_by
             WHERE ' . $where . '
             ORDER BY r.created_at DESC
             LIMIT ' . $paginator->perPage . ' OFFSET ' . $paginator->offset(),
            $bindings
        );

        return $this->view('admin.reports', [
            'title' => __('admin.reports'),
            'reports' => $reports,
            'paginator' => $paginator,
            'status' => $status,
            'activePage' => 'admin.reports',
        ]);
    }

    public function resolve(Request $request): Response
    {
        $this->authorize('admin.reports');
        $admin = $this->requireUser();
        $status = (string) $request->input('status', 'resolved');
        $note = (string) $request->input('resolution_note', '');

        $this->container->make(ReportService::class)->resolve((int) $request->routeParam('id'), $admin, $status, $note);
        $this->container->make(Database::class)->insert('audit_logs', [
            'admin_id' => (int) $admin['id'],
            'action' => 'report.' . $status,
            'object_type' => 'report',
            'object_id' => (int) $request->routeParam('id'),
            'after_data' => json_encode(['status' => $status]),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'created_at' => utc_now(),
        ]);

        $this->container->make(Session::class)->flash('success', __('admin.report_resolved'));

        return $this->redirect(route('admin.reports'));
    }
}
