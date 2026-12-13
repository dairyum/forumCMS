<?php

declare(strict_types=1);

use App\Controllers\AttachmentController;
use App\Controllers\AuthController;
use App\Controllers\ConversationController;
use App\Controllers\HomeController;
use App\Controllers\LocaleController;
use App\Controllers\MembersController;
use App\Controllers\NotificationController;
use App\Controllers\PageController;
use App\Controllers\ProfileController;
use App\Controllers\ReportController;
use App\Controllers\SearchController;
use App\Controllers\SettingsController;
use App\Middleware\Authenticate;
use App\Middleware\RedirectIfAuthenticated;

/** @var App\Core\Router $router */

$router->get('/', [HomeController::class, 'index'])->name('home');
$router->get('/pages/{slug}', [PageController::class, 'show'])->name('pages.show');
$router->get('/members', [MembersController::class, 'index'])->name('members.index');
$router->get('/members/{username}', [ProfileController::class, 'show'])->where('username', '[a-zA-Z0-9_.-]+')->name('profile.show');
$router->get('/search', [SearchController::class, 'index'])->name('search.index');
$router->get('/attachment/{id}', [AttachmentController::class, 'download'])->where('id', '[0-9]+')->name('attachments.download');
$router->get('/sitemap.xml', [\App\Controllers\SitemapController::class, 'index'])->name('sitemap');
$router->get('/robots.txt', [\App\Controllers\SitemapController::class, 'robots'])->name('robots');

$router->post('/locale/{locale}', [LocaleController::class, 'switch'])->where('locale', '[a-z]{2}')->name('locale.switch');

$router->get('/login', [AuthController::class, 'showLogin'], [RedirectIfAuthenticated::class])->name('login');
$router->post('/login', [AuthController::class, 'login'], [RedirectIfAuthenticated::class])->name('login.post');
$router->get('/register', [AuthController::class, 'showRegister'], [RedirectIfAuthenticated::class])->name('register');
$router->post('/register', [AuthController::class, 'register'], [RedirectIfAuthenticated::class])->name('register.post');
$router->post('/logout', [AuthController::class, 'logout'], [Authenticate::class])->name('logout');

$router->get('/password/forgot', [AuthController::class, 'showForgot'], [RedirectIfAuthenticated::class])->name('password.request');
$router->post('/password/forgot', [AuthController::class, 'sendReset'], [RedirectIfAuthenticated::class])->name('password.email');
$router->get('/password/reset/{token}', [AuthController::class, 'showReset'])->name('password.reset');
$router->post('/password/reset', [AuthController::class, 'resetPassword'])->name('password.update');
$router->get('/verify-email/{token}', [AuthController::class, 'verifyEmail'])->name('verify.email');
$router->post('/verify-email/resend', [AuthController::class, 'resendVerification'], [Authenticate::class])->name('verify.resend');

$router->get('/two-factor-challenge', [AuthController::class, 'showTwoFactor'])->name('two-factor.challenge');
$router->post('/two-factor-challenge', [AuthController::class, 'verifyTwoFactor'])->name('two-factor.verify');

$router->get('/settings', [SettingsController::class, 'index'], [Authenticate::class])->name('settings.index');
$router->post('/settings/profile', [SettingsController::class, 'updateProfile'], [Authenticate::class])->name('settings.profile');
$router->post('/settings/preferences', [SettingsController::class, 'updatePreferences'], [Authenticate::class])->name('settings.preferences');
$router->post('/settings/password', [SettingsController::class, 'updatePassword'], [Authenticate::class])->name('settings.password');
$router->post('/settings/email', [SettingsController::class, 'updateEmail'], [Authenticate::class])->name('settings.email');
$router->post('/settings/username', [SettingsController::class, 'updateUsername'], [Authenticate::class])->name('settings.username');
$router->post('/settings/avatar', [SettingsController::class, 'updateAvatar'], [Authenticate::class])->name('settings.avatar');
$router->post('/settings/sessions/revoke', [SettingsController::class, 'revokeSession'], [Authenticate::class])->name('settings.sessions.revoke');
$router->post('/settings/sessions/revoke-all', [SettingsController::class, 'revokeAllSessions'], [Authenticate::class])->name('settings.sessions.revoke_all');
$router->post('/settings/two-factor/enable', [SettingsController::class, 'enableTwoFactor'], [Authenticate::class])->name('settings.twofactor.enable');
$router->post('/settings/two-factor/confirm', [SettingsController::class, 'confirmTwoFactor'], [Authenticate::class])->name('settings.twofactor.confirm');
$router->post('/settings/two-factor/disable', [SettingsController::class, 'disableTwoFactor'], [Authenticate::class])->name('settings.twofactor.disable');
$router->get('/settings/export', [SettingsController::class, 'exportData'], [Authenticate::class])->name('settings.export');
$router->post('/settings/delete', [SettingsController::class, 'deleteAccount'], [Authenticate::class])->name('settings.delete');

$router->get('/notifications', [NotificationController::class, 'index'], [Authenticate::class])->name('notifications.index');
$router->post('/notifications/{id}/read', [NotificationController::class, 'markRead'], [Authenticate::class])->where('id', '[0-9]+')->name('notifications.read');
$router->post('/notifications/read-all', [NotificationController::class, 'markAllRead'], [Authenticate::class])->name('notifications.read_all');
$router->post('/notifications/{id}/delete', [NotificationController::class, 'destroy'], [Authenticate::class])->where('id', '[0-9]+')->name('notifications.delete');

$router->get('/messages', [ConversationController::class, 'index'], [Authenticate::class])->name('conversations.index');
$router->get('/messages/new', [ConversationController::class, 'create'], [Authenticate::class])->name('conversations.create');
$router->post('/messages/new', [ConversationController::class, 'store'], [Authenticate::class])->name('conversations.store');
$router->get('/messages/{id}', [ConversationController::class, 'show'], [Authenticate::class])->where('id', '[0-9]+')->name('conversations.show');
$router->post('/messages/{id}/reply', [ConversationController::class, 'reply'], [Authenticate::class])->where('id', '[0-9]+')->name('conversations.reply');
$router->post('/messages/{id}/leave', [ConversationController::class, 'leave'], [Authenticate::class])->where('id', '[0-9]+')->name('conversations.leave');

$router->post('/users/{username}/follow', [ProfileController::class, 'toggleFollow'], [Authenticate::class])->where('username', '[a-zA-Z0-9_.-]+')->name('profile.follow');
$router->post('/users/{username}/block', [ProfileController::class, 'toggleBlock'], [Authenticate::class])->where('username', '[a-zA-Z0-9_.-]+')->name('profile.block');
$router->get('/users/search', [ProfileController::class, 'search'])->name('profile.search');

$router->get('/install', [\App\Controllers\InstallerController::class, 'locked'])->name('install.locked');
