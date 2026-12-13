<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Sanitizer;
use PHPUnit\Framework\TestCase;

final class SanitizerTest extends TestCase
{
    public function testStripsScriptsAndEventHandlers(): void
    {
        $sanitizer = new Sanitizer();
        $clean = $sanitizer->clean('<p onclick="alert(1)">Hello<script>alert(2)</script><img src="x" onerror="alert(3)"></p>');

        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringContainsString('Hello', $clean);
    }

    public function testRemovesJavascriptUrls(): void
    {
        $sanitizer = new Sanitizer();
        $clean = $sanitizer->clean('<a href="javascript:alert(1)">x</a>');

        $this->assertStringNotContainsString('javascript:', $clean);
    }

    public function testAllowsSafeFormatting(): void
    {
        $sanitizer = new Sanitizer();
        $clean = $sanitizer->clean('<p>Hello <strong>world</strong></p><ul><li>one</li></ul>');

        $this->assertStringContainsString('<strong>world</strong>', $clean);
        $this->assertStringContainsString('<li>one</li>', $clean);
    }

    public function testMarkdownConvertsAndSanitizes(): void
    {
        $sanitizer = new Sanitizer();
        $clean = $sanitizer->render("**bold**\n\n<script>alert(1)</script>", 'markdown');

        $this->assertStringContainsString('<strong>bold</strong>', $clean);
        $this->assertStringNotContainsString('<script', $clean);
    }

    public function testPlainTextExtraction(): void
    {
        $sanitizer = new Sanitizer();
        $this->assertSame('Hello world', $sanitizer->cleanText('<p>Hello <strong>world</strong></p>'));
    }
}
