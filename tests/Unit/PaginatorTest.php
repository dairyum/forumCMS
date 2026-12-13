<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Paginator;
use PHPUnit\Framework\TestCase;

final class PaginatorTest extends TestCase
{
    public function testMetadataAndOffsets(): void
    {
        $paginator = new Paginator(105, 10, 3, '/topics', ['q' => 'php']);

        $this->assertSame(11, $paginator->lastPage());
        $this->assertSame(20, $paginator->offset());
        $this->assertSame(21, $paginator->from());
        $this->assertSame(30, $paginator->to());
        $this->assertSame(2, $paginator->previousPage());
        $this->assertSame(4, $paginator->nextPage());
        $this->assertSame('/topics?q=php&page=4', $paginator->url(4));
        $this->assertTrue($paginator->hasPages());
    }

    public function testWindowIncludesFirstAndLast(): void
    {
        $paginator = new Paginator(200, 10, 10);
        $window = $paginator->window(1);

        $this->assertContains(1, $window);
        $this->assertContains(20, $window);
        $this->assertContains(10, $window);
        $this->assertContains(null, $window);
    }
}
