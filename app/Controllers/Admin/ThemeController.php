<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Settings;
use App\Exceptions\NotFoundException;

class ThemeController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('admin.themes');
        $db = $this->container->make(Database::class);
        $themes = [];

        foreach (glob(base_path('themes/*'), GLOB_ONLYDIR) ?: [] as $directory) {
            $manifestPath = $directory . '/theme.json';

            if (!is_file($manifestPath)) {
                continue;
            }

            $manifest = json_decode((string) file_get_contents($manifestPath), true);

            if (!is_array($manifest)) {
                continue;
            }

            $themeId = basename($directory);
            $row = $db->first('SELECT * FROM themes WHERE theme_id = ?', [$themeId]);
            $themes[] = [
                'id' => $themeId,
                'manifest' => $manifest,
                'row' => $row,
                'active' => setting('site.theme', 'modern-light') === $themeId,
            ];
        }

        return $this->view('admin.themes', [
            'title' => __('admin.themes'),
            'themes' => $themes,
            'activePage' => 'admin.themes',
        ]);
    }

    public function activate(Request $request): Response
    {
        $this->authorize('admin.themes');
        $themeId = (string) $request->routeParam('theme');
        $directory = base_path('themes/' . $themeId);

        if (preg_match('/^[a-zA-Z0-9_-]+$/', $themeId) !== 1 || !is_file($directory . '/theme.json')) {
            throw new NotFoundException();
        }

        $manifest = json_decode((string) file_get_contents($directory . '/theme.json'), true);

        if (!is_array($manifest) || ($manifest['id'] ?? '') !== $themeId) {
            throw new NotFoundException();
        }

        $db = $this->container->make(Database::class);
        $db->execute('UPDATE themes SET is_default = 0');
        $existing = $db->scalar('SELECT COUNT(*) FROM themes WHERE theme_id = ?', [$themeId]);

        if ((int) $existing > 0) {
            $db->execute('UPDATE themes SET is_default = 1, status = ? WHERE theme_id = ?', ['active', $themeId]);
        } else {
            $db->insert('themes', [
                'theme_id' => $themeId,
                'name' => (string) ($manifest['name'] ?? $themeId),
                'version' => (string) ($manifest['version'] ?? '1.0.0'),
                'author' => (string) ($manifest['author'] ?? ''),
                'description' => (string) ($manifest['description'] ?? ''),
                'status' => 'active',
                'is_default' => 1,
                'created_at' => utc_now(),
            ]);
        }

        $this->container->make(Settings::class)->set('site.theme', $themeId);
        $this->container->make(Settings::class)->flush();
        $this->syncPublicAssets($directory, base_path('public/themes/' . $themeId));

        $db->insert('audit_logs', [
            'admin_id' => user_id(),
            'action' => 'theme.activate',
            'object_type' => 'theme',
            'object_id' => null,
            'after_data' => json_encode(['theme' => $themeId]),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'created_at' => utc_now(),
        ]);

        $this->container->make(Session::class)->flash('success', __('admin.theme_activated'));

        return $this->redirect(route('admin.themes'));
    }

    private function syncPublicAssets(string $source, string $destination): void
    {
        if (!is_dir($destination)) {
            @mkdir($destination, 0775, true);
        }

        $assetSource = $source . '/assets/css/theme.css';

        if (is_file($assetSource)) {
            @copy($assetSource, $destination . '/theme.css');
        }
    }
}
