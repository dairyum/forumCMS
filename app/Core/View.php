<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Secure template engine with automatic output escaping.
 *
 * Templates are plain files using a small Blade-like syntax. They are
 * compiled to cached PHP files; no eval() is used and arbitrary PHP inside
 * templates is not supported.
 */
class View
{
    /** @var array<string, mixed> */
    private array $shared = [];

    private ?string $theme = null;

    public function __construct(
        private readonly Config $config,
        private readonly string $viewPath,
        private readonly string $themePath,
        private readonly string $cachePath
    ) {
        if (!is_dir($cachePath)) {
            @mkdir($cachePath, 0775, true);
        }
    }

    public function setTheme(?string $theme): void
    {
        $this->theme = $theme !== null && preg_match('/^[a-zA-Z0-9_-]+$/', $theme) === 1 ? $theme : null;
    }

    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    /** @return array<string, mixed> */
    public function shared(): array
    {
        return $this->shared;
    }

    public function render(string $template, array $data = []): string
    {
        $this->assertTemplateName($template);
        $data = array_merge($this->shared, $data);
        $compiled = $this->compile($template);

        return $this->evaluate($compiled, $data);
    }

    public function renderPartial(string $template, array $data = []): string
    {
        return $this->render($template, $data);
    }

    /**
     * Renders if the template exists; otherwise returns null (used for
     * optional theme overrides in plugins).
     */
    public function renderIfExists(string $template, array $data = []): ?string
    {
        $path = $this->findTemplate($template);

        if ($path === null) {
            return null;
        }

        return $this->evaluate($this->compilePath($template, $path), array_merge($this->shared, $data));
    }

    private function evaluate(string $compiled, array $data): string
    {
        $renderer = function (string $__compiledPath, array $__data): string {
            extract($__data, EXTR_SKIP);
            ob_start();

            try {
                require $__compiledPath;

                return (string) ob_get_clean();
            } catch (\Throwable $exception) {
                ob_end_clean();

                throw $exception;
            }
        };

        return $renderer($compiled, $data);
    }

    private function assertTemplateName(string $template): void
    {
        if (preg_match('/^[a-zA-Z0-9_\-\.\/]+$/', $template) !== 1) {
            throw new RuntimeException('Invalid template name: ' . $template);
        }
    }

    private function findTemplate(string $template): ?string
    {
        $this->assertTemplateName($template);
        $relative = str_replace('.', '/', $template) . '.php';

        if ($this->theme !== null) {
            $themeFile = $this->themePath . '/' . $this->theme . '/views/' . $relative;

            if (is_file($themeFile)) {
                return $themeFile;
            }
        }

        $default = $this->viewPath . '/' . $relative;

        return is_file($default) ? $default : null;
    }

    private function compile(string $template): string
    {
        $path = $this->findTemplate($template);

        if ($path === null) {
            throw new RuntimeException(sprintf('View [%s] not found.', $template));
        }

        return $this->compilePath($template, $path);
    }

    private function compilePath(string $template, string $sourcePath): string
    {
        $compiled = $this->cachePath . '/' . hash('sha256', $template . '|' . $sourcePath) . '.php';
        $sourceTime = (int) filemtime($sourcePath);
        $compiledTime = is_file($compiled) ? (int) filemtime($compiled) : 0;

        if ($compiledTime >= $sourceTime && $compiledTime > 0) {
            return $compiled;
        }

        $contents = file_get_contents($sourcePath);

        if ($contents === false) {
            throw new RuntimeException('Unable to read template: ' . $sourcePath);
        }

        $php = $this->compileString($contents, $template);
        $temporary = $compiled . '.' . bin2hex(random_bytes(4)) . '.tmp';

        if (file_put_contents($temporary, $php, LOCK_EX) === false) {
            throw new RuntimeException('Unable to write compiled template.');
        }

        if (!@rename($temporary, $compiled)) {
            @unlink($temporary);
            throw new RuntimeException('Unable to publish compiled template.');
        }

        @touch($compiled, $sourceTime);

        return $compiled;
    }

    private function compileString(string $contents, string $templateName): string
    {
        $contents = str_replace(['<?', '?>'], ['&lt;?', '?&gt;'], $contents);

        $layout = null;

        if (preg_match('/^\s*@extends\(\s*\'([^\']+)\'\s*\)\s*/', $contents, $matches) === 1) {
            $layout = $matches[1];
            $contents = substr($contents, strlen($matches[0]));
        }

        $contents = preg_replace('/\{\{--.*?--\}\}/s', '', $contents) ?? $contents;

        $contents = preg_replace(
            '/\{!!\s*(.+?)\s*!!\}/s',
            '<?php echo $1; ?>',
            $contents
        ) ?? $contents;

        $contents = preg_replace(
            '/\{\{\s*(.+?)\s*\}\}/s',
            '<?php echo e($1); ?>',
            $contents
        ) ?? $contents;

        $contents = str_replace('@csrf', '<?php echo csrf_field(); ?>', $contents);
        $contents = str_replace('@nonce', '<?php echo e(csrf_nonce()); ?>', $contents);
        $contents = preg_replace(
            '/@method\(\s*\'([^\']+)\'\s*\)/',
            '<?php echo method_field(\'$1\'); ?>',
            $contents
        ) ?? $contents;

        $contents = preg_replace_callback(
            '/@yield\(\s*\'([^\']+)\'\s*(?:,\s*\'([^\']*)\'\s*)?\)/',
            static function (array $matches): string {
                if (isset($matches[2])) {
                    return '<?php echo $__sections[\'' . $matches[1] . '\'] ?? \'' . addslashes($matches[2]) . '\'; ?>';
                }

                return '<?php echo $__sections[\'' . $matches[1] . '\'] ?? \'\'; ?>';
            },
            $contents
        ) ?? $contents;

        $contents = preg_replace(
            '/@section\(\s*\'([^\']+)\'\s*\)/',
            '<?php $__sections[\'$1\'] = \'\'; ob_start(); ?>',
            $contents
        ) ?? $contents;

        $contents = str_replace('@endsection', '<?php $__sections[array_key_last($__sections)] = ob_get_clean(); ?>', $contents);
        $contents = str_replace('@show', '<?php echo $__sections[array_key_last($__sections)]; ?>', $contents);

        $contents = preg_replace_callback(
            '/@include\(\s*\'([^\']+)\'\s*(?:,\s*([^\)]+))?\)/',
            static function (array $matches): string {
                $data = isset($matches[2]) && trim($matches[2]) !== ''
                    ? trim($matches[2])
                    : 'get_defined_vars()';

                return '<?php echo $this->renderPartial(\'' . $matches[1] . '\', ' . $data . '); ?>';
            },
            $contents
        ) ?? $contents;

        $contents = $this->replaceDirective($contents, 'if', static fn (string $expr): string => '<?php if (' . $expr . '): ?>');
        $contents = $this->replaceDirective($contents, 'elseif', static fn (string $expr): string => '<?php elseif (' . $expr . '): ?>');
        $contents = $this->replaceDirective($contents, 'forelse', static fn (string $expr): string => '<?php $__loopEmpty = true; foreach (' . $expr . '): $__loopEmpty = false; ?>');
        $contents = str_replace('@empty', '<?php endforeach; if ($__loopEmpty): ?>', $contents);
        $contents = str_replace('@endforelse', '<?php endif; ?>', $contents);
        $contents = $this->replaceDirective($contents, 'foreach', static fn (string $expr): string => '<?php foreach (' . $expr . '): ?>');
        $contents = $this->replaceDirective($contents, 'unless', static fn (string $expr): string => '<?php if (!(' . $expr . ')): ?>');
        $contents = $this->replaceDirective($contents, 'selected', static fn (string $expr): string => '<?php echo (' . $expr . ') ? \' selected\' : \'\'; ?>');
        $contents = $this->replaceDirective($contents, 'checked', static fn (string $expr): string => '<?php echo (' . $expr . ') ? \' checked\' : \'\'; ?>');
        $contents = $this->replaceDirective($contents, 'disabled', static fn (string $expr): string => '<?php echo (' . $expr . ') ? \' disabled\' : \'\'; ?>');

        $contents = str_replace('@else', '<?php else: ?>', $contents);
        $contents = str_replace('@endif', '<?php endif; ?>', $contents);
        $contents = str_replace('@endforeach', '<?php endforeach; ?>', $contents);
        $contents = str_replace('@endunless', '<?php endif; ?>', $contents);
        $contents = preg_replace('/@auth\b/', '<?php if (auth_check()): ?>', $contents) ?? $contents;
        $contents = str_replace('@endauth', '<?php endif; ?>', $contents);
        $contents = preg_replace('/@guest\b/', '<?php if (!auth_check()): ?>', $contents) ?? $contents;
        $contents = str_replace('@endguest', '<?php endif; ?>', $contents);

        $layoutPath = null;

        if ($layout !== null) {
            $layoutPath = $this->compile($layout);
        }

        if ($layout !== null) {
            $layoutPath = $this->compile($layout);
        }

        $header = <<<'PHP'
<?php
$__sections = $__sections ?? [];
$__layout = null;
ob_start();
?>
PHP;

        $footer = $layoutPath !== null
            ? '<?php $__content = ob_get_clean(); $__sections[\'content\'] = $__sections[\'content\'] ?? $__content; include ' . var_export($layoutPath, true) . '; ?>'
            : '<?php echo ob_get_clean(); ?>';

        return $header . "\n" . $contents . "\n" . $footer;
    }

    private function replaceDirective(string $contents, string $name, callable $format): string
    {
        $needle = '@' . $name . '(';
        $offset = 0;
        $length = strlen($contents);

        while (($start = strpos($contents, $needle, $offset)) !== false) {
            $expressionStart = $start + strlen($needle);
            $depth = 1;
            $index = $expressionStart;
            $quote = null;

            while ($index < $length) {
                $character = $contents[$index];

                if ($quote !== null) {
                    if ($character === '\\') {
                        $index += 2;
                        continue;
                    }

                    if ($character === $quote) {
                        $quote = null;
                    }

                    $index++;
                    continue;
                }

                if ($character === "'" || $character === '"') {
                    $quote = $character;
                    $index++;
                    continue;
                }

                if ($character === '(') {
                    $depth++;
                } elseif ($character === ')') {
                    $depth--;

                    if ($depth === 0) {
                        break;
                    }
                }

                $index++;
            }

            if ($depth !== 0) {
                break;
            }

            $expression = substr($contents, $expressionStart, $index - $expressionStart);
            $replacement = $format(trim($expression));
            $contents = substr($contents, 0, $start) . $replacement . substr($contents, $index + 1);
            $offset = $start + strlen($replacement);
            $length = strlen($contents);
        }

        return $contents;
    }
}
