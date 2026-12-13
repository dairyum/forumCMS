<?php

declare(strict_types=1);

use App\Controllers\InstallerController;

/** @var App\Core\Router $router */

$router->get('/install', [InstallerController::class, 'index'])->name('install.index');
$router->post('/install/language', [InstallerController::class, 'language'])->name('install.language');
$router->get('/install/requirements', [InstallerController::class, 'requirements'])->name('install.requirements');
$router->post('/install/requirements', [InstallerController::class, 'requirementsPost'])->name('install.requirements.post');
$router->get('/install/database', [InstallerController::class, 'database'])->name('install.database');
$router->post('/install/database', [InstallerController::class, 'databasePost'])->name('install.database.post');
$router->get('/install/site', [InstallerController::class, 'site'])->name('install.site');
$router->post('/install/site', [InstallerController::class, 'sitePost'])->name('install.site.post');
$router->get('/install/admin', [InstallerController::class, 'admin'])->name('install.admin');
$router->post('/install/admin', [InstallerController::class, 'adminPost'])->name('install.admin.post');
$router->get('/install/mail', [InstallerController::class, 'mail'])->name('install.mail');
$router->post('/install/mail', [InstallerController::class, 'mailPost'])->name('install.mail.post');
$router->get('/install/demo', [InstallerController::class, 'demo'])->name('install.demo');
$router->post('/install/finish', [InstallerController::class, 'finish'])->name('install.finish');
$router->get('/install/locked', [InstallerController::class, 'locked'])->name('install.locked');
