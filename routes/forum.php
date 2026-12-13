<?php

declare(strict_types=1);

use App\Controllers\Forum\ForumController;
use App\Controllers\Forum\PostController;
use App\Controllers\Forum\ReactionController;
use App\Controllers\Forum\ReactionViewersController;
use App\Controllers\Forum\ReportController;
use App\Controllers\Forum\TopicController;
use App\Controllers\Forum\TopicPreviewController;
use App\Controllers\Moderation\ModerationController;
use App\Middleware\Authenticate;
use App\Middleware\RequireModerator;

/** @var App\Core\Router $router */

$router->get('/f/{slug}', [ForumController::class, 'show'])->name('forum.show');
$router->post('/f/{slug}/unlock', [ForumController::class, 'unlock'])->name('forum.unlock');
$router->post('/f/{slug}/mark-read', [ForumController::class, 'markRead'], [Authenticate::class])->name('forum.mark_read');

$router->get('/f/{slug}/new-topic', [TopicController::class, 'create'], [Authenticate::class])->name('topic.create');
$router->post('/f/{slug}/new-topic', [TopicController::class, 'store'], [Authenticate::class])->name('topic.store');
$router->post('/preview', [TopicPreviewController::class, 'preview'], [Authenticate::class])->name('content.preview');

$router->get('/t/{id}/{slug?}', [TopicController::class, 'show'])->where('id', '[0-9]+')->name('topic.show');
$router->get('/t/{id}/edit', [TopicController::class, 'edit'], [Authenticate::class])->where('id', '[0-9]+')->name('topic.edit');
$router->post('/t/{id}/edit', [TopicController::class, 'update'], [Authenticate::class])->where('id', '[0-9]+')->name('topic.update');
$router->post('/t/{id}/delete', [TopicController::class, 'destroy'], [Authenticate::class])->where('id', '[0-9]+')->name('topic.delete');
$router->post('/t/{id}/reply', [PostController::class, 'store'], [Authenticate::class])->where('id', '[0-9]+')->name('post.store');
$router->post('/t/{id}/subscribe', [TopicController::class, 'subscribe'], [Authenticate::class])->where('id', '[0-9]+')->name('topic.subscribe');
$router->post('/t/{id}/bookmark', [TopicController::class, 'bookmark'], [Authenticate::class])->where('id', '[0-9]+')->name('topic.bookmark');
$router->post('/t/{id}/solve', [TopicController::class, 'solve'], [Authenticate::class])->where('id', '[0-9]+')->name('topic.solve');
$router->post('/t/{id}/vote', [TopicController::class, 'vote'], [Authenticate::class])->where('id', '[0-9]+')->name('topic.vote');
$router->post('/t/{id}/mark-read', [TopicController::class, 'markRead'], [Authenticate::class])->where('id', '[0-9]+')->name('topic.mark_read');

$router->post('/posts/{id}/edit', [PostController::class, 'update'], [Authenticate::class])->where('id', '[0-9]+')->name('post.update');
$router->post('/posts/{id}/delete', [PostController::class, 'destroy'], [Authenticate::class])->where('id', '[0-9]+')->name('post.delete');
$router->post('/posts/{id}/react', [ReactionController::class, 'toggle'], [Authenticate::class])->where('id', '[0-9]+')->name('post.react');
$router->get('/posts/{id}/reactions', [ReactionViewersController::class, 'index'])->where('id', '[0-9]+')->name('post.reactions');
$router->post('/posts/{id}/report', [ReportController::class, 'storePost'], [Authenticate::class])->where('id', '[0-9]+')->name('post.report');
$router->post('/topics/{id}/report', [ReportController::class, 'storeTopic'], [Authenticate::class])->where('id', '[0-9]+')->name('topic.report');

$router->get('/moderation', [ModerationController::class, 'index'], [Authenticate::class, RequireModerator::class])->name('moderation.index');
$router->get('/moderation/reports', [ModerationController::class, 'reports'], [Authenticate::class, RequireModerator::class])->name('moderation.reports');
$router->post('/moderation/reports/{id}/resolve', [ModerationController::class, 'resolve'], [Authenticate::class, RequireModerator::class])->where('id', '[0-9]+')->name('moderation.reports.resolve');
$router->post('/moderation/warn/{userId}', [ModerationController::class, 'warn'], [Authenticate::class, RequireModerator::class])->where('userId', '[0-9]+')->name('moderation.warn');
