<?php

declare(strict_types=1);

use App\Controllers\Api\AuthApiController;
use App\Controllers\Api\CategoryApiController;
use App\Controllers\Api\ForumApiController;
use App\Controllers\Api\NotificationApiController;
use App\Controllers\Api\PostApiController;
use App\Controllers\Api\SearchApiController;
use App\Controllers\Api\StatisticsApiController;
use App\Controllers\Api\TopicApiController;
use App\Controllers\Api\UserApiController;
use App\Middleware\ApiAuthenticate;
use App\Middleware\ApiCors;
use App\Middleware\ApiThrottle;

/** @var App\Core\Router $router */

$router->group([
    'prefix' => 'api/v1',
    'middleware' => [ApiCors::class, ApiThrottle::class],
], function ($router): void {
    $router->post('/auth/login', [AuthApiController::class, 'login']);
    $router->post('/auth/register', [AuthApiController::class, 'register']);

    $router->get('/categories', [CategoryApiController::class, 'index']);
    $router->get('/forums', [ForumApiController::class, 'index']);
    $router->get('/topics', [TopicApiController::class, 'index']);
    $router->get('/topics/{id}', [TopicApiController::class, 'show'])->where('id', '[0-9]+');
    $router->get('/topics/{id}/posts', [TopicApiController::class, 'posts'])->where('id', '[0-9]+');
    $router->get('/posts/{id}', [PostApiController::class, 'show'])->where('id', '[0-9]+');
    $router->get('/users/{id}', [UserApiController::class, 'show'])->where('id', '[0-9]+');
    $router->get('/search', [SearchApiController::class, 'index']);
    $router->get('/statistics', [StatisticsApiController::class, 'index']);

    $router->group(['middleware' => [ApiAuthenticate::class]], function ($router): void {
        $router->post('/topics', [TopicApiController::class, 'store']);
        $router->post('/topics/{id}/posts', [PostApiController::class, 'store'])->where('id', '[0-9]+');
        $router->post('/posts/{id}/reactions', [PostApiController::class, 'react'])->where('id', '[0-9]+');
        $router->get('/notifications', [NotificationApiController::class, 'index']);
        $router->post('/notifications/{id}/read', [NotificationApiController::class, 'read'])->where('id', '[0-9]+');
    });

    $router->options('/{any?}', static fn (): \App\Core\Response => \App\Core\Response::noContent(204), [ApiCors::class])->where('any', '.*');
});

