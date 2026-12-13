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

class LanguageController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('admin.languages');
        $db = $this->container->make(Database::class);
        $languages = $db->select('SELECT * FROM languages ORDER BY is_default DESC, code ASC');
        $counts = [];

        foreach ($languages as $language) {
            $counts[$language['code']] = (int) $db->scalar(
                'SELECT COUNT(*) FROM translations WHERE language_code = ?',
                [$language['code']]
            );
        }

        return $this->view('admin.languages.index', [
            'title' => __('admin.languages'),
            'languages' => $languages,
            'counts' => $counts,
            'activePage' => 'admin.languages',
        ]);
    }

    public function setDefault(Request $request): Response
    {
        $this->authorize('admin.languages');
        $code = (string) $request->routeParam('code');
        $db = $this->container->make(Database::class);
        $exists = (int) $db->scalar('SELECT COUNT(*) FROM languages WHERE code = ?', [$code]);

        if ($exists === 0) {
            throw new NotFoundException();
        }

        $db->execute('UPDATE languages SET is_default = 0');
        $db->execute('UPDATE languages SET is_default = 1, is_active = 1 WHERE code = ?', [$code]);
        $this->container->make(Settings::class)->set('site.locale', $code);
        $this->container->make(Settings::class)->flush();
        $db->insert('audit_logs', [
            'admin_id' => user_id(),
            'action' => 'language.default',
            'object_type' => 'language',
            'object_id' => null,
            'after_data' => json_encode(['code' => $code]),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'created_at' => utc_now(),
        ]);

        $this->container->make(Session::class)->flash('success', __('admin.saved'));

        return $this->redirect(route('admin.languages'));
    }

    public function toggle(Request $request): Response
    {
        $this->authorize('admin.languages');
        $code = (string) $request->routeParam('code');
        $db = $this->container->make(Database::class);
        $language = $db->first('SELECT * FROM languages WHERE code = ?', [$code]);

        if ($language === null) {
            throw new NotFoundException();
        }

        if ((int) $language['is_default'] === 1) {
            $this->container->make(Session::class)->flash('error', __('admin.language_default_locked'));

            return $this->redirect(route('admin.languages'));
        }

        $db->execute('UPDATE languages SET is_active = ? WHERE code = ?', [(int) $language['is_active'] === 1 ? 0 : 1, $code]);
        $this->container->make(Session::class)->flash('success', __('admin.saved'));

        return $this->redirect(route('admin.languages'));
    }
}
