<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Cache;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Settings;

class MaintenanceController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('admin.maintenance');
        $db = $this->container->make(Database::class);
        $settings = $this->container->make(Settings::class);
        $views = glob(storage_path('cache/views/*.php')) ?: [];
        $cacheFiles = glob(storage_path('cache/*/*.cache')) ?: [];

        $uploadsSize = 0;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(storage_path('uploads'), \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $uploadsSize += (int) $file->getSize();
            }
        }

        return $this->view('admin.maintenance', [
            'title' => __('admin.maintenance'),
            'settings' => $settings,
            'viewsCount' => count($views),
            'cacheFiles' => count($cacheFiles),
            'uploadsSize' => $uploadsSize,
            'jobs' => (int) $db->scalar('SELECT COUNT(*) FROM jobs'),
            'failedJobs' => (int) $db->scalar('SELECT COUNT(*) FROM failed_jobs'),
            'tasks' => $db->select('SELECT * FROM scheduled_tasks ORDER BY name ASC'),
            'activePage' => 'admin.maintenance',
        ]);
    }

    public function clearCache(Request $request): Response
    {
        $this->authorize('admin.maintenance');
        $this->container->make(Cache::class)->flush();

        foreach (glob(storage_path('cache/views/*.php')) ?: [] as $file) {
            @unlink($file);
        }

        $this->container->make(Database::class)->insert('audit_logs', [
            'admin_id' => user_id(),
            'action' => 'maintenance.cache_clear',
            'object_type' => 'maintenance',
            'object_id' => null,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'created_at' => utc_now(),
        ]);

        $this->container->make(Session::class)->flash('success', __('admin.cache_cleared'));

        return $this->redirect(route('admin.maintenance'));
    }

    public function toggleMaintenance(Request $request): Response
    {
        $this->authorize('admin.maintenance');
        $settings = $this->container->make(Settings::class);
        $enabled = !$settings->bool('site.maintenance', false);
        $settings->set('site.maintenance', $enabled, 'bool');

        $this->container->make(Database::class)->insert('audit_logs', [
            'admin_id' => user_id(),
            'action' => 'maintenance.mode',
            'object_type' => 'settings',
            'object_id' => null,
            'after_data' => json_encode(['enabled' => $enabled]),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'created_at' => utc_now(),
        ]);

        $this->container->make(Session::class)->flash('success', __('admin.maintenance_done'));

        return $this->redirect(route('admin.maintenance'));
    }
}
