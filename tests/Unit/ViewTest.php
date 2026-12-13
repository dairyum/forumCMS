<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Config;
use App\Core\View;
use PHPUnit\Framework\TestCase;

final class ViewTest extends TestCase
{
    private string $views;
    private string $themes;
    private string $cache;

    protected function setUp(): void
    {
        $base = sys_get_temp_dir() . '/nexus-view-test-' . bin2hex(random_bytes(4));
        $this->views = $base . '/views';
        $this->themes = $base . '/themes';
        $this->cache = $base . '/cache';
        mkdir($this->views . '/layouts', 0777, true);
        mkdir($this->cache, 0777, true);

        file_put_contents($this->views . '/layouts/app.php', '<html><body>@yield(\'content\')</body></html>');
        file_put_contents($this->views . '/page.php', "@extends('layouts.app')\n@section('content')\n<h1>{{ \$title }}</h1>{!! \$raw !!}\n@endsection");
    }

    public function testEscapesVariablesAndRendersLayout(): void
    {
        $config = new Config(base_path('config'));
        $view = new View($config, $this->views, $this->themes, $this->cache);
        $html = $view->render('page', ['title' => '<script>alert(1)</script>', 'raw' => '<strong>safe</strong>']);

        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('<strong>safe</strong>', $html);
        $this->assertStringContainsString('<html><body>', $html);
    }
}
