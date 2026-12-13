<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Container;
use PHPUnit\Framework\TestCase;

final class DummyService
{
    public function value(): string
    {
        return 'resolved';
    }
}

final class DummyConsumer
{
    public function __construct(public readonly DummyService $service)
    {
    }
}

final class ContainerTest extends TestCase
{
    public function testAutowiresConstructorDependencies(): void
    {
        $container = new Container();
        $consumer = $container->make(DummyConsumer::class);

        $this->assertInstanceOf(DummyConsumer::class, $consumer);
        $this->assertSame('resolved', $consumer->service->value());
    }

    public function testSingletonsReturnSameInstance(): void
    {
        $container = new Container();
        $container->singleton(DummyService::class, fn (): DummyService => new DummyService());

        $this->assertSame($container->make(DummyService::class), $container->make(DummyService::class));
    }

    public function testInstanceBinding(): void
    {
        $container = new Container();
        $instance = new DummyService();
        $container->instance('dummy', $instance);

        $this->assertSame($instance, $container->make('dummy'));
    }
}
