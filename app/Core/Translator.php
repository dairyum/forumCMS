<?php

declare(strict_types=1);

namespace App\Core;

/**
 * File based internationalization with fallback chain, placeholders,
 * pluralization and locale-aware formatting.
 */
class Translator
{
    private string $locale;
    private string $fallback;
    /** @var array<string, array<string, mixed>> */
    private array $loaded = [];
    /** @var array<int, string> */
    private array $supported = [];

    /** @var array<int, string> */
    private array $activeLocales = [];

    public function __construct(
        private readonly Config $config,
        private readonly string $languagePath
    ) {
        $this->locale = (string) $config->get('app.locale', 'es');
        $this->fallback = (string) $config->get('app.fallback_locale', 'en');
        $this->supported = $this->discoverLocales();
    }

    /** @return array<int, string> */
    public function discoverLocales(): array
    {
        $locales = [];

        foreach (glob($this->languagePath . '/*', GLOB_ONLYDIR) ?: [] as $directory) {
            $locales[] = basename($directory);
        }

        sort($locales);

        return $locales;
    }

    /** @param array<int, string> $locales */
    public function setActiveLocales(array $locales): void
    {
        $this->activeLocales = array_values(array_filter(
            $locales,
            fn (string $code): bool => in_array($code, $this->supported, true)
        ));
    }

    /** @return array<int, string> */
    public function supported(): array
    {
        return $this->activeLocales !== [] ? $this->activeLocales : $this->supported;
    }

    public function setLocale(string $locale): void
    {
        if (preg_match('/^[a-z]{2}(_[A-Z]{2})?$/', $locale) === 1) {
            $this->locale = $locale;
        }
    }

    public function locale(): string
    {
        return $this->locale;
    }

    public function fallback(): string
    {
        return $this->fallback;
    }

    public function isRtl(): bool
    {
        return in_array($this->locale, ['ar', 'fa', 'he', 'ur'], true);
    }

    /**
     * Resolves the locale from session, user preference, cookie or browser.
     */
    public function detect(?Request $request = null, ?Session $session = null): string
    {
        $candidate = null;

        if ($session !== null) {
            $candidate = $session->get('locale');
        }

        if (!is_string($candidate) && $request !== null) {
            $candidate = $request->cookie('locale');
        }

        if (!is_string($candidate) && $request !== null) {
            $candidate = $this->browserLocale($request->header('accept-language', ''));
        }

        if (is_string($candidate) && $this->isSupported($candidate)) {
            return $candidate;
        }

        return $this->locale;
    }

    public function browserLocale(?string $header): ?string
    {
        if ($header === null || $header === '') {
            return null;
        }

        $parts = explode(',', $header);

        foreach ($parts as $part) {
            $locale = strtolower(trim(explode(';', $part)[0]));

            if (str_contains($locale, '-')) {
                $locale = explode('-', $locale)[0];
            }

            if ($this->isSupported($locale)) {
                return $locale;
            }
        }

        return null;
    }

    public function isSupported(string $locale): bool
    {
        if (!preg_match('/^[a-zA-Z_-]+$/', $locale)) {
            return false;
        }

        $available = $this->activeLocales !== [] ? $this->activeLocales : $this->supported;

        return in_array($locale, $available, true);
    }

    public function get(string $key, array $replacements = [], ?string $locale = null): string
    {
        $locale ??= $this->locale;
        $value = $this->lookup($key, $locale);

        if ($value === null && $locale !== $this->fallback) {
            $value = $this->lookup($key, $this->fallback);
        }

        if ($value === null) {
            if ((bool) $this->config->get('app.debug', false)) {
                return $key;
            }

            return $key;
        }

        if (str_contains($value, '|') && isset($replacements['count'])) {
            $value = $this->choosePlural($value, (int) $replacements['count']);
        }

        return $this->replace($value, $replacements);
    }

    public function has(string $key, ?string $locale = null): bool
    {
        return $this->lookup($key, $locale ?? $this->locale) !== null;
    }

    private function lookup(string $key, string $locale): ?string
    {
        $segments = explode('.', $key);
        $group = $segments[0];

        if (count($segments) === 1) {
            $group = 'messages';
            $segments = ['messages', $key];
        }

        $translations = $this->loadGroup($locale, $group);
        $value = $translations;

        foreach (array_slice($segments, 1) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return null;
            }

            $value = $value[$segment];
        }

        return is_string($value) ? $value : null;
    }

    /** @return array<string, mixed> */
    private function loadGroup(string $locale, string $group): array
    {
        $cacheKey = $locale . ':' . $group;

        if (isset($this->loaded[$cacheKey])) {
            return $this->loaded[$cacheKey];
        }

        if (preg_match('/^[a-zA-Z0-9_-]+$/', $locale) !== 1 || preg_match('/^[a-zA-Z0-9_-]+$/', $group) !== 1) {
            return [];
        }

        $file = $this->languagePath . '/' . $locale . '/' . $group . '.php';

        if (!is_file($file)) {
            return $this->loaded[$cacheKey] = [];
        }

        $data = require $file;

        return $this->loaded[$cacheKey] = is_array($data) ? $data : [];
    }

    private function choosePlural(string $forms, int $count): string
    {
        $parts = explode('|', $forms);
        $count = abs($count);

        return match (count($parts)) {
            1 => $parts[0],
            2 => $count === 1 ? $parts[0] : $parts[1],
            default => $count === 0
                ? $parts[0]
                : ($count === 1 ? ($parts[1] ?? $parts[0]) : ($parts[2] ?? end($parts))),
        };
    }

    private function replace(string $value, array $replacements): string
    {
        foreach ($replacements as $key => $replacement) {
            if (!is_scalar($replacement)) {
                continue;
            }

            $value = str_replace(
                [':' . $key, '{' . $key . '}'],
                (string) $replacement,
                $value
            );
        }

        return $value;
    }

    public function formatDate(int|string|\DateTimeInterface $value, string $format = 'medium', ?string $timezone = null): string
    {
        $date = $this->toDateTime($value, $timezone ?? (string) $this->config->get('app.timezone', 'UTC'));

        if ($date === null) {
            return '';
        }

        if (class_exists(\IntlDateFormatter::class)) {
            $styles = [
                'short' => \IntlDateFormatter::SHORT,
                'medium' => \IntlDateFormatter::MEDIUM,
                'long' => \IntlDateFormatter::LONG,
                'full' => \IntlDateFormatter::FULL,
            ];

            $formatter = new \IntlDateFormatter(
                $this->intlLocale(),
                $styles[$format] ?? \IntlDateFormatter::MEDIUM,
                \IntlDateFormatter::SHORT,
                $date->getTimezone()->getName()
            );

            $result = $formatter->format($date);

            return $result === false ? $date->format('Y-m-d H:i') : $result;
        }

        $formats = [
            'short' => 'd/m/Y H:i',
            'medium' => 'd M Y H:i',
            'long' => 'j \d\e F \d\e Y H:i',
            'full' => 'l, j \d\e F \d\e Y H:i',
        ];

        return $date->format($formats[$format] ?? $formats['medium']);
    }

    public function formatNumber(float|int $value, int $decimals = 0): string
    {
        if (class_exists(\NumberFormatter::class)) {
            $formatter = new \NumberFormatter($this->intlLocale(), \NumberFormatter::DECIMAL);

            return (string) $formatter->format($value);
        }

        return number_format($value, $decimals, $this->locale === 'es' ? ',' : '.', $this->locale === 'es' ? '.' : ',');
    }

    public function toDateTime(int|string|\DateTimeInterface $value, string $timezone = 'UTC'): ?\DateTimeImmutable
    {
        try {
            if ($value instanceof \DateTimeInterface) {
                $date = \DateTimeImmutable::createFromInterface($value);
            } elseif (is_int($value) || ctype_digit($value)) {
                $date = new \DateTimeImmutable('@' . (int) $value);
            } else {
                $date = new \DateTimeImmutable($value, new \DateTimeZone('UTC'));
            }

            return $date->setTimezone(new \DateTimeZone($timezone));
        } catch (\Throwable) {
            return null;
        }
    }

    private function intlLocale(): string
    {
        return $this->locale === 'es' ? 'es_ES' : 'en_US';
    }
}
