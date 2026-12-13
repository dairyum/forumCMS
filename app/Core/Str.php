<?php

declare(strict_types=1);

namespace App\Core;

class Str
{
    public static function random(int $bytes = 32): string
    {
        return bin2hex(random_bytes($bytes));
    }

    public static function uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    public static function slug(string $value, string $fallback = 'item'): string
    {
        $original = $value;
        $value = trim($value);

        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);

            if ($converted !== false) {
                $value = $converted;
            }
        }

        $value = strtolower($value);
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
        $value = trim($value, '-');
        $value = preg_replace('/-+/', '-', $value) ?? '';
        $value = substr($value, 0, 180);
        $value = rtrim($value, '-');

        if ($value === '') {
            $value = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $original) ?? '');
            $value = trim($value, '-');
        }

        return $value !== '' ? $value : $fallback;
    }

    public static function limit(string $value, int $limit = 100, string $end = '…'): string
    {
        if (mb_strlen($value) <= $limit) {
            return $value;
        }

        return rtrim(mb_substr($value, 0, $limit)) . $end;
    }

    public static function words(string $html, int $limit = 40): string
    {
        $plain = trim(preg_replace('/\s+/', ' ', strip_tags($html)) ?? '');

        return self::limit($plain, $limit * 6);
    }

    public static function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $initials = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $initials !== '' ? $initials : '?';
    }

    public static function normalizeUsername(string $username): string
    {
        return (string) preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $username);
    }

    public static function containsHtml(string $value): bool
    {
        return $value !== strip_tags($value);
    }
}
