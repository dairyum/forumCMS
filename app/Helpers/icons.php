<?php

declare(strict_types=1);

if (!function_exists('icon')) {
    /**
     * Font Awesome Free icon renderer (self-hosted, solid style).
     * Keeps the legacy icon() API used across all templates.
     */
    function icon(string $name, string $class = 'icon', int $size = 20): string
    {
        $map = [
            'activity' => 'fa-chart-line',
            'alert' => 'fa-triangle-exclamation',
            'archive' => 'fa-box-archive',
            'arrow-right' => 'fa-arrow-right',
            'bell' => 'fa-bell',
            'bold' => 'fa-bold',
            'bookmark' => 'fa-bookmark',
            'bullhorn' => 'fa-bullhorn',
            'calendar' => 'fa-calendar-days',
            'chart' => 'fa-chart-column',
            'check' => 'fa-check',
            'chevron-down' => 'fa-chevron-down',
            'chevron-left' => 'fa-chevron-left',
            'chevron-right' => 'fa-chevron-right',
            'circle-question' => 'fa-circle-question',
            'code' => 'fa-code',
            'comments' => 'fa-comments',
            'database' => 'fa-database',
            'download' => 'fa-download',
            'edit' => 'fa-pen',
            'ellipsis' => 'fa-ellipsis',
            'external' => 'fa-arrow-up-right-from-square',
            'eye' => 'fa-eye',
            'eye-slash' => 'fa-eye-slash',
            'flag' => 'fa-flag',
            'gift' => 'fa-gift',
            'globe' => 'fa-globe',
            'hashtag' => 'fa-hashtag',
            'heading' => 'fa-heading',
            'heart' => 'fa-heart',
            'home' => 'fa-house',
            'image' => 'fa-image',
            'info' => 'fa-circle-info',
            'italic' => 'fa-italic',
            'layers' => 'fa-layer-group',
            'lightbulb' => 'fa-lightbulb',
            'link' => 'fa-link',
            'list-ol' => 'fa-list-ol',
            'list-ul' => 'fa-list-ul',
            'lock' => 'fa-lock',
            'login' => 'fa-right-to-bracket',
            'logout' => 'fa-right-from-bracket',
            'mail' => 'fa-envelope',
            'menu' => 'fa-bars',
            'message' => 'fa-comment',
            'minus' => 'fa-minus',
            'moon' => 'fa-moon',
            'palette' => 'fa-palette',
            'pin' => 'fa-thumbtack',
            'plus' => 'fa-plus',
            'puzzle' => 'fa-puzzle-piece',
            'quote' => 'fa-quote-left',
            'reply' => 'fa-reply',
            'search' => 'fa-magnifying-glass',
            'send' => 'fa-paper-plane',
            'settings' => 'fa-gear',
            'share' => 'fa-share-nodes',
            'shield' => 'fa-shield-halved',
            'sparkles' => 'fa-wand-magic-sparkles',
            'strikethrough' => 'fa-strikethrough',
            'sun' => 'fa-sun',
            'tag' => 'fa-tag',
            'trash' => 'fa-trash-can',
            'underline' => 'fa-underline',
            'user' => 'fa-user',
            'users' => 'fa-users',
            'wrench' => 'fa-wrench',
            'x' => 'fa-xmark',
        ];

        $fa = $map[strtolower($name)] ?? 'fa-circle-info';
        $class = preg_replace('/[^a-zA-Z0-9 _-]/', '', $class) ?: 'icon';
        $size = max(10, min(96, $size));

        return '<i class="fa-solid ' . $fa . ' fa-fw ' . $class . '" style="font-size:' . $size . 'px" aria-hidden="true"></i>';
    }
}

if (!function_exists('fa_icon')) {
    /**
     * Renders a Font Awesome class list stored in the database (reactions,
     * forum icons, badges). Invalid values fall back safely.
     */
    function fa_icon(?string $classes, int $size = 14, string $fallback = 'fa-solid fa-circle-info'): string
    {
        $parts = preg_split('/\s+/', trim((string) $classes)) ?: [];
        $safe = [];

        foreach ($parts as $part) {
            if (preg_match('/^fa-[a-z0-9-]+$/', $part) === 1) {
                $safe[] = $part;
            }
        }

        if (array_intersect($safe, ['fa-solid', 'fa-regular', 'fa-brands']) === []) {
            array_unshift($safe, 'fa-solid');
        }

        if ($safe === []) {
            $safe = explode(' ', $fallback);
        }

        $size = max(10, min(96, $size));

        return '<i class="' . e(implode(' ', $safe)) . ' fa-fw" style="font-size:' . $size . 'px" aria-hidden="true"></i>';
    }
}
