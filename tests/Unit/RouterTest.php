<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Container;
use App\Core\Request;
use App\Core\Router;
use App\Exceptions\NotFoundException;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    private function router(): Router
    {
        $router = new Router(new Container());
        $router->get('/f/{slug}', static fn (): string => 'forum')->where('slug', '[a-z-]+')->name('forum.show');
        $router->post('/topics', static fn (): array => ['ok' => true])->name('topics.store');

        return $router;
    }

    public function testDispatchesMatchingRoute(): void
    {
        $request = new Request('GET', '/f/general');
        $response = $this->router()->dispatch($request);

        $this->assertSame(200, $response->status());
        $this->assertSame('forum', $response->content());
        $this->assertSame('general', $request->routeParam('slug'));
    }

    public function testReturnsJsonForArrayResponse(): void
    {
        $response = $this->router()->dispatch(new Request('POST', '/topics'));

        $this->assertSame(200, $response->status());
        $this->assertSame('application/json; charset=UTF-8', $response->headers()['Content-Type']);
        $this->assertSame('{"ok":true}', $response->content());
    }

    public function testMissingRouteThrowsNotFound(): void
    {
        $this->expectException(NotFoundException::class);
        $this->router()->dispatch(new Request('GET', '/missing'));
    }

    public function testNamedRouteGeneration(): void
    {
        $router = $this->router();

        $this->assertSame('/f/support', $router->route('forum.show', ['slug' => 'support']));
        $this->assertSame('/topics?page=2', $router->route('topics.store', ['page' => 2]));
    }
}
