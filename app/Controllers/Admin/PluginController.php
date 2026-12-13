<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Exceptions\NotFoundException;

class PluginController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('admin.plugins');
        $db = $this->container->make(Database::class);
        $installed = $db->select('SELECT * FROM plugins ORDER BY name ASC');
        $manifests = [];

        foreach (glob(base_path('plugins/*'), GLOB_ONLYDIR) ?: [] as $directory) {
            $manifestPath = $directory . '/plugin.json';

            if (!is_file($manifestPath)) {
                continue;
            }

            $manifest = json_decode((string) file_get_contents($manifestPath), true);

            if (is_array($manifest) && !empty($manifest['id'])) {
                $manifests[(string) $manifest['id']] = $manifest;
            }
        }

        return $this->view('admin.plugins', [
            'title' => __('admin.plugins'),
            'plugins' => $installed,
            'manifests' => $manifests,
            'activePage' => 'admin.plugins',
        ]);
    }

    public function activate(Request $request): Response
    {
        $this->authorize('admin.plugins');
        $id = (string) $request->routeParam('plugin');
        $db = $this->container->make(Database::class);
        $plugin = $db->first('SELECT * FROM plugins WHERE plugin_id = ?', [$id]);

        if ($plugin === null) {
            throw new NotFoundException();
        }

        $manifestPath = base_path('plugins/' . ($plugin['entry'] ? dirname((string) $plugin['entry']) . '/' : '') . 'plugin.json');

        if (!is_file($manifestPath)) {
            $manifestPath = base_path('plugins/' . $id . '/plugin.json');
        }

        $db->execute('UPDATE plugins SET status = ?, error_message = NULL WHERE plugin_id = ?', ['active', $id]);
        $this->audit('plugin.activate', $id);
        $this->container->make(Session::class)->flash('success', __('admin.plugin_activated'));

        return $this->redirect(route('admin.plugins'));
    }

    public function deactivate(Request $request): Response
    {
        $this->authorize('admin.plugins');
        $id = (string) $request->routeParam('plugin');
        $db = $this->container->make(Database::class);

        if ((int) $db->scalar('SELECT COUNT(*) FROM plugins WHERE plugin_id = ?', [$id]) === 0) {
            throw new NotFoundException();
        }

        $db->execute('UPDATE plugins SET status = ? WHERE plugin_id = ?', ['inactive', $id]);
        $this->audit('plugin.deactivate', $id);
        $this->container->make(Session::class)->flash('success', __('admin.plugin_deactivated'));

        return $this->redirect(route('admin.plugins'));
    }

    private function audit(string $action, string $id): void
    {
        try {
            $this->container->make(Database::class)->insert('audit_logs', [
                'admin_id' => user_id(),
                'action' => $action,
                'object_type' => 'plugin',
                'object_id' => null,
                'after_data' => json_encode(['plugin' => $id]),
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'created_at' => utc_now(),
            ]);
        } catch (\Throwable) {
        }
    }
}
