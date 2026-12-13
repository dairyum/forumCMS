<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Config;
use App\Core\Translator;
use PHPUnit\Framework\TestCase;

final class TranslatorTest extends TestCase
{
    private function translator(): Translator
    {
        return new Translator(new Config(base_path('config')), base_path('resources/languages'));
    }

    public function testLoadsSpanishAndEnglish(): void
    {
        $translator = $this->translator();
        $translator->setLocale('es');
        $this->assertSame('Iniciar sesión', $translator->get('auth.login'));

        $translator->setLocale('en');
        $this->assertSame('Log in', $translator->get('auth.login'));
    }

    public function testPlaceholders(): void
    {
        $translator = $this->translator();
        $translator->setLocale('es');

        $this->assertSame(
            'hace 5 minutos',
            $translator->get('time.minutes_ago', ['count' => 5])
        );
    }

    public function testFallbackLocale(): void
    {
        $translator = $this->translator();
        $translator->setLocale('es');

        $this->assertNotSame('', $translator->get('forum.index_title'));
        $this->assertSame('auth.login', $translator->get('auth.login', [], 'en') === 'Log in' ? 'auth.login' : 'mismatch');
    }

    public function testBrowserDetection(): void
    {
        $translator = $this->translator();

        $this->assertSame('es', $translator->browserLocale('es-CO,es;q=0.9,en;q=0.8'));
        $this->assertSame('en', $translator->browserLocale('fr-FR,en;q=0.9'));
    }
}
