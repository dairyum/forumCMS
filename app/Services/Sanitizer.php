<?php

declare(strict_types=1);

namespace App\Services;

use HTMLPurifier;
use HTMLPurifier_Config;

/**
 * Server-side content sanitization. Raw HTML is only accepted after being
 * filtered by HTMLPurifier with a strict allow-list. BBCode and Markdown are
 * converted to HTML first and sanitized afterwards.
 */
class Sanitizer
{
    private ?HTMLPurifier $purifier = null;

    public function clean(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $purifier = $this->purifier();

        if ($purifier === null) {
            return $this->fallbackClean($html);
        }

        $clean = $purifier->purify($html);

        return trim($clean);
    }

    public function cleanText(string $html): string
    {
        $spaced = preg_replace('/<(br|\/p|\/li|\/h[1-6]|\/div|\/blockquote|\/tr|\/td)\b[^>]*>/i', ' $0', $html) ?? $html;
        $text = strip_tags($spaced);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/', ' ', $text) ?? '';

        return trim($text);
    }

    public function render(string $content, string $format = 'html'): string
    {
        return match ($format) {
            'markdown' => $this->fromMarkdown($content),
            'bbcode' => $this->fromBbcode($content),
            default => $this->clean($content),
        };
    }

    public function fromMarkdown(string $markdown): string
    {
        if (class_exists(\League\CommonMark\CommonMarkConverter::class)) {
            try {
                $converter = new \League\CommonMark\CommonMarkConverter([
                    'html_input' => 'strip',
                    'allow_unsafe_links' => false,
                    'max_nesting_level' => 20,
                ]);

                return $this->clean($converter->convert($markdown)->getContent());
            } catch (\Throwable) {
                return $this->clean(nl2br(e($markdown)));
            }
        }

        return $this->clean('<p>' . nl2br(e($markdown)) . '</p>');
    }

    public function fromBbcode(string $bbcode): string
    {
        $text = e($bbcode);
        $text = nl2br($text);

        $replacements = [
            '/\[b\](.*?)\[\/b\]/is' => '<strong>$1</strong>',
            '/\[i\](.*?)\[\/i\]/is' => '<em>$1</em>',
            '/\[u\](.*?)\[\/u\]/is' => '<u>$1</u>',
            '/\[s\](.*?)\[\/s\]/is' => '<s>$1</s>',
            '/\[quote\](.*?)\[\/quote\]/is' => '<blockquote>$1</blockquote>',
            '/\[code\](.*?)\[\/code\]/is' => '<pre><code>$1</code></pre>',
            '/\[spoiler\](.*?)\[\/spoiler\]/is' => '<blockquote class="spoiler"><strong>Spoiler</strong><br>$1</blockquote>',
            '/\[url\](https?:\/\/[^\s\[]+)\[\/url\]/is' => '<a href="$1" rel="nofollow noopener" target="_blank">$1</a>',
            '/\[url=(https?:\/\/[^\]]+)\](.*?)\[\/url\]/is' => '<a href="$1" rel="nofollow noopener" target="_blank">$2</a>',
            '/\[img\](https?:\/\/[^\s\[]+)\[\/img\]/is' => '<img src="$1" alt="" loading="lazy">',
            '/\[color=(#[0-9a-fA-F]{3,6})\](.*?)\[\/color\]/is' => '<span style="color:$1">$2</span>',
            '/\[size=([1-3])\](.*?)\[\/size\]/is' => '<span class="text-size-$1">$2</span>',
            '/\[list\](.*?)\[\/list\]/is' => '<ul>$1</ul>',
            '/\[\*\]\s*(.*?)(?=\n|$)/is' => '<li>$1</li>',
        ];

        foreach ($replacements as $pattern => $replacement) {
            $text = preg_replace($pattern, $replacement, $text) ?? $text;
        }

        return $this->clean($text);
    }

    private function purifier(): ?HTMLPurifier
    {
        if ($this->purifier !== null) {
            return $this->purifier;
        }

        if (!class_exists(HTMLPurifier::class) || !class_exists(HTMLPurifier_Config::class)) {
            return null;
        }

        $config = HTMLPurifier_Config::createDefault();
        $config->set('HTML.Doctype', 'HTML 4.01 Transitional');
        $config->set('HTML.Allowed', implode(',', [
            'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'del', 'ins',
            'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'blockquote', 'code', 'pre',
            'a[href|title|rel|target]', 'img[src|alt|width|height]',
            'table', 'thead', 'tbody', 'tr', 'th', 'td', 'hr', 'span', 'div',
            'span[class|style]', 'div[class]', 'code[class]', 'pre[class]',
            'p[style]',
        ]));
        $config->set('CSS.AllowedProperties', 'text-align,color,background-color,font-size,font-weight,text-decoration');
        $config->set('AutoFormat.AutoParagraph', false);
        $config->set('AutoFormat.Linkify', false);
        $config->set('AutoFormat.RemoveEmpty', true);
        $config->set('HTML.TargetBlank', true);
        $config->set('HTML.Nofollow', true);
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
        $config->set('Attr.EnableID', false);
        $config->set('Core.EscapeInvalidTags', true);
        $config->set('Cache.DefinitionImpl', null);

        $cachePath = storage_path('cache/htmlpurifier');

        if (!is_dir($cachePath)) {
            @mkdir($cachePath, 0775, true);
        }

        $config->set('Cache.SerializerPath', $cachePath);

        return $this->purifier = new HTMLPurifier($config);
    }

    private function fallbackClean(string $html): string
    {
        $allowed = '<p><br><strong><b><em><i><u><s><del><h2><h3><h4><ul><ol><li><blockquote><code><pre><a><img><table><thead><tbody><tr><th><td><hr><span><div><code>';

        $clean = strip_tags($html, $allowed);
        $clean = preg_replace('/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
        $clean = preg_replace('/\sstyle\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
        $clean = preg_replace('/(href|src)\s*=\s*("|\')\s*javascript:[^"\']*("|\')/i', '$1="#"', $clean) ?? $clean;

        return trim($clean);
    }
}
