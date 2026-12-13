<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Exceptions\ValidationException;
use App\Services\AuthService;
use App\Services\FileStorage;

class SettingsController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->requireUser();
        $db = $this->container->make(Database::class);
        $preferences = $db->first('SELECT * FROM user_preferences WHERE user_id = ?', [(int) $user['id']]);
        $profileDetails = $db->first('SELECT * FROM user_profiles WHERE user_id = ?', [(int) $user['id']]);
        $notifications = is_array(json_decode((string) ($preferences['notifications'] ?? ''), true))
            ? json_decode((string) $preferences['notifications'], true)
            : [];
        $privacy = is_array(json_decode((string) ($preferences['privacy'] ?? ''), true))
            ? json_decode((string) $preferences['privacy'], true)
            : [];
        $sessions = $db->select(
            'SELECT * FROM user_sessions WHERE user_id = ? AND revoked_at IS NULL ORDER BY last_activity DESC',
            [(int) $user['id']]
        );
        $session = $this->container->make(Session::class);
        $setup = $session->get('__2fa_setup_view');
        $recoveryCodes = $session->get('__2fa_recovery_codes');
        $session->forget('__2fa_recovery_codes');
        $session->forget('__2fa_setup_view');

        return $this->view('settings.index', [
            'title' => __('profile.account_settings'),
            'profile' => $user,
            'profileDetails' => $profileDetails,
            'preferences' => $preferences,
            'notificationPrefs' => $notifications,
            'privacyPrefs' => $privacy,
            'sessions' => $sessions,
            'currentSessionHash' => hash('sha256', $session->id()),
            'twoFactorSetup' => is_array($setup) ? $setup : null,
            'recoveryCodes' => is_array($recoveryCodes) ? $recoveryCodes : null,
            'activePage' => 'settings',
        ]);
    }

    public function updateProfile(Request $request): Response
    {
        $user = $this->requireUser();
        $validator = $this->container->make(\App\Core\Validator::class);

        if (!$validator->validate($request->all(), [
            'display_name' => 'nullable|string|max:80',
            'bio' => 'nullable|string|max:2000',
            'location' => 'nullable|string|max:100',
            'website' => 'nullable|url|max:255',
            'signature' => 'nullable|string|max:1000',
        ])) {
            throw new ValidationException($validator->errors());
        }

        $this->container->make(AuthService::class)->updateProfile($user, $request->all());
        $this->container->make(Session::class)->flash('success', __('profile.updated'));

        return $this->redirect(route('settings.index') . '#profile');
    }

    public function updatePreferences(Request $request): Response
    {
        $user = $this->requireUser();
        $this->container->make(AuthService::class)->updatePreferences($user, $request->all());

        if (in_array($request->input('locale'), ['es', 'en'], true)) {
            $this->container->make(Session::class)->put('locale', (string) $request->input('locale'));
        }

        $this->container->make(Session::class)->flash('success', __('profile.saved'));

        return $this->redirect(route('settings.index') . '#preferences');
    }

    public function updatePassword(Request $request): Response
    {
        $user = $this->requireUser();
        $validator = $this->container->make(\App\Core\Validator::class);

        if (!$validator->validate($request->all(), [
            'current_password' => 'required|string',
            'password' => 'required|string|confirmed|password_policy',
        ])) {
            throw new ValidationException($validator->errors());
        }

        $changed = $this->container->make(AuthService::class)->changePassword(
            $user,
            (string) $request->input('current_password'),
            (string) $request->input('password')
        );

        if (!$changed) {
            throw new ValidationException(['current_password' => [__('auth.password_incorrect')]]);
        }

        $this->container->make(Session::class)->flash('success', __('auth.password_changed'));

        return $this->redirect(route('settings.index') . '#security');
    }

    public function updateEmail(Request $request): Response
    {
        $user = $this->requireUser();
        $this->container->make(AuthService::class)->requestEmailChange(
            $user,
            (string) $request->input('email'),
            (string) $request->input('password')
        );

        $this->container->make(Session::class)->flash('status', __('auth.verify_email_sent_change'));

        return $this->redirect(route('settings.index') . '#account');
    }

    public function updateUsername(Request $request): Response
    {
        $user = $this->requireUser();
        $this->container->make(AuthService::class)->updateUsername(
            $user,
            (string) $request->input('username'),
            (string) $request->input('password')
        );

        $this->container->make(Session::class)->flash('success', __('auth.username_changed'));

        return $this->redirect(route('settings.index') . '#account');
    }

    public function updateAvatar(Request $request): Response
    {
        $user = $this->requireUser();
        $file = $request->file('avatar');

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new ValidationException(['avatar' => [__('uploads.no_file')]]);
        }

        $path = $this->container->make(FileStorage::class)->storeAvatar($file, (int) $user['id']);

        if (!empty($user['avatar_path'])) {
            @unlink(base_path('public/media/' . basename((string) $user['avatar_path'])));
        }

        $this->container->make(Database::class)->execute(
            'UPDATE users SET avatar_path = ? WHERE id = ?',
            [$path, (int) $user['id']]
        );

        $this->container->make(Session::class)->flash('success', __('profile.updated'));

        return $this->redirect(route('settings.index') . '#profile');
    }

    public function revokeSession(Request $request): Response
    {
        $user = $this->requireUser();
        $hash = (string) $request->input('session', '');
        $current = hash('sha256', $this->container->make(Session::class)->id());

        if ($hash === $current) {
            return $this->redirect(route('settings.index') . '#security');
        }

        $this->container->make(AuthService::class)->revokeSession((int) $user['id'], $hash);
        $this->container->make(Session::class)->flash('success', __('profile.session_revoked'));

        return $this->redirect(route('settings.index') . '#security');
    }

    public function revokeAllSessions(Request $request): Response
    {
        $user = $this->requireUser();
        $current = hash('sha256', $this->container->make(Session::class)->id());
        $this->container->make(AuthService::class)->revokeOtherSessions((int) $user['id'], $current);
        $this->container->make(Session::class)->flash('success', __('profile.sessions_revoked'));

        return $this->redirect(route('settings.index') . '#security');
    }

    public function enableTwoFactor(Request $request): Response
    {
        $user = $this->requireUser();
        $setup = $this->container->make(AuthService::class)->beginTwoFactorSetup($user);
        $this->container->make(Session::class)->put('__2fa_setup_view', $setup);

        return $this->redirect(route('settings.index') . '#two-factor');
    }

    public function confirmTwoFactor(Request $request): Response
    {
        $user = $this->requireUser();
        $codes = $this->container->make(AuthService::class)->confirmTwoFactorSetup(
            $user,
            (string) $request->input('code', '')
        );
        $session = $this->container->make(Session::class);
        $session->put('__2fa_recovery_codes', $codes);
        $session->flash('success', __('auth.two_factor_enabled'));

        return $this->redirect(route('settings.index') . '#two-factor');
    }

    public function disableTwoFactor(Request $request): Response
    {
        $user = $this->requireUser();
        $this->container->make(AuthService::class)->disableTwoFactor($user, (string) $request->input('password', ''));
        $this->container->make(Session::class)->flash('success', __('auth.two_factor_disabled'));

        return $this->redirect(route('settings.index') . '#two-factor');
    }

    public function exportData(Request $request): Response
    {
        $user = $this->requireUser();
        $data = $this->container->make(AuthService::class)->exportData($user);

        return $this->json($data)->withHeader(
            'Content-Disposition',
            'attachment; filename="nexusforum-data-' . preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $user['username']) . '.json"'
        );
    }

    public function deleteAccount(Request $request): Response
    {
        $user = $this->requireUser();
        $this->container->make(AuthService::class)->anonymizeAccount($user, (string) $request->input('password', ''));
        $this->container->make(\App\Core\Auth::class)->logout();
        $this->container->make(Session::class)->flash('success', __('profile.account_deleted'));

        return $this->redirect(route('home'));
    }
}
