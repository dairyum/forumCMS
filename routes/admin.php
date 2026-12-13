<?php

declare(strict_types=1);

use App\Controllers\Admin\AuditController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\ForumAdminController;
use App\Controllers\Admin\LanguageController;
use App\Controllers\Admin\MaintenanceController;
use App\Controllers\Admin\PageAdminController;
use App\Controllers\Admin\PluginController;
use App\Controllers\Admin\ReportAdminController;
use App\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Controllers\Admin\ThemeController;
use App\Controllers\Admin\UserAdminController;
use App\Middleware\Authenticate;
use App\Middleware\RequireAdmin;

/** @var App\Core\Router $router */

$router->group([
    'prefix' => 'admin',
    'middleware' => [Authenticate::class, RequireAdmin::class],
], function ($router): void {
    $router->get('/', [DashboardController::class, 'index'])->name('admin.dashboard');

    $router->get('/users', [UserAdminController::class, 'index'])->name('admin.users');
    $router->get('/users/{id}', [UserAdminController::class, 'edit'])->where('id', '[0-9]+')->name('admin.users.edit');
    $router->post('/users/{id}', [UserAdminController::class, 'update'])->where('id', '[0-9]+')->name('admin.users.update');
    $router->post('/users/{id}/status', [UserAdminController::class, 'status'])->where('id', '[0-9]+')->name('admin.users.status');
    $router->post('/users/{id}/verify', [UserAdminController::class, 'verify'])->where('id', '[0-9]+')->name('admin.users.verify');
    $router->post('/users/{id}/delete', [UserAdminController::class, 'delete'])->where('id', '[0-9]+')->name('admin.users.delete');

    $router->get('/forums', [ForumAdminController::class, 'index'])->name('admin.forums');
    $router->get('/forums/create', [ForumAdminController::class, 'create'])->name('admin.forums.create');
    $router->post('/forums', [ForumAdminController::class, 'store'])->name('admin.forums.store');
    $router->get('/forums/{id}', [ForumAdminController::class, 'edit'])->where('id', '[0-9]+')->name('admin.forums.edit');
    $router->post('/forums/{id}', [ForumAdminController::class, 'update'])->where('id', '[0-9]+')->name('admin.forums.update');
    $router->post('/forums/{id}/delete', [ForumAdminController::class, 'destroy'])->where('id', '[0-9]+')->name('admin.forums.delete');
    $router->post('/categories', [ForumAdminController::class, 'storeCategory'])->name('admin.categories.store');
    $router->post('/categories/{id}', [ForumAdminController::class, 'updateCategory'])->where('id', '[0-9]+')->name('admin.categories.update');
    $router->post('/categories/{id}/delete', [ForumAdminController::class, 'destroyCategory'])->where('id', '[0-9]+')->name('admin.categories.delete');

    $router->get('/settings', [AdminSettingsController::class, 'index'])->name('admin.settings');
    $router->post('/settings', [AdminSettingsController::class, 'update'])->name('admin.settings.update');
    $router->post('/settings/mail/test', [AdminSettingsController::class, 'testMail'])->name('admin.settings.mail_test');

    $router->get('/themes', [ThemeController::class, 'index'])->name('admin.themes');
    $router->post('/themes/{theme}/activate', [ThemeController::class, 'activate'])->where('theme', '[a-zA-Z0-9_-]+')->name('admin.themes.activate');

    $router->get('/languages', [LanguageController::class, 'index'])->name('admin.languages');
    $router->post('/languages/{code}/default', [LanguageController::class, 'setDefault'])->where('code', '[a-z]{2}')->name('admin.languages.default');
    $router->post('/languages/{code}/toggle', [LanguageController::class, 'toggle'])->where('code', '[a-z]{2}')->name('admin.languages.toggle');

    $router->get('/plugins', [PluginController::class, 'index'])->name('admin.plugins');
    $router->post('/plugins/{plugin}/activate', [PluginController::class, 'activate'])->where('plugin', '[a-zA-Z0-9_-]+')->name('admin.plugins.activate');
    $router->post('/plugins/{plugin}/deactivate', [PluginController::class, 'deactivate'])->where('plugin', '[a-zA-Z0-9_-]+')->name('admin.plugins.deactivate');

    $router->get('/reports', [ReportAdminController::class, 'index'])->name('admin.reports');
    $router->post('/reports/{id}/resolve', [ReportAdminController::class, 'resolve'])->where('id', '[0-9]+')->name('admin.reports.resolve');

    $router->get('/pages', [PageAdminController::class, 'index'])->name('admin.pages');
    $router->get('/pages/create', [PageAdminController::class, 'create'])->name('admin.pages.create');
    $router->post('/pages', [PageAdminController::class, 'store'])->name('admin.pages.store');
    $router->get('/pages/{id}', [PageAdminController::class, 'edit'])->where('id', '[0-9]+')->name('admin.pages.edit');
    $router->post('/pages/{id}', [PageAdminController::class, 'update'])->where('id', '[0-9]+')->name('admin.pages.update');
    $router->post('/pages/{id}/delete', [PageAdminController::class, 'destroy'])->where('id', '[0-9]+')->name('admin.pages.delete');

    $router->get('/audit', [AuditController::class, 'index'])->name('admin.audit');
    $router->get('/maintenance', [MaintenanceController::class, 'index'])->name('admin.maintenance');
    $router->post('/maintenance/cache', [MaintenanceController::class, 'clearCache'])->name('admin.maintenance.cache');
    $router->post('/maintenance/maintenance-mode', [MaintenanceController::class, 'toggleMaintenance'])->name('admin.maintenance.mode');
});
