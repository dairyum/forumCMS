<?php

declare(strict_types=1);

namespace App\Core;

use Psr\Log\AbstractLogger;
use Stringable;
use Throwable;

if (!interface_exists(\Psr\Log\LoggerInterface::class)) {
    require_once dirname(__DIR__, 2) . '/bootstrap/psr_log_polyfill.php';
}

/**
 * PSR-3 compatible file logger with daily rotation and context redaction.
 */
class Logger extends AbstractLogger
{
    private const REDACTED_KEYS = [
        'password', 'password_confirmation', 'current_password', 'token', 'csrf',
        'secret', 'authorization', 'cookie', 'api_key', 'two_factor_secret',
    ];

    public function __construct(
        private readonly string $logPath,
        private readonly string $minLevel = 'debug',
        private readonly bool $enabled = true
    ) {
        if (!is_dir($this->logPath)) {
            @mkdir($this->logPath, 0775, true);
        }
    }

    public function log($level, Stringable|string $message, array $context = []): void
    {
        if (!$this->enabled || !$this->shouldLog((string) $level)) {
            return;
        }

        $file = $this->logPath . DIRECTORY_SEPARATOR . 'nexus-' . gmdate('Y-m-d') . '.log';

        $entry = sprintf(
            "[%s] %s.%s: %s %s\n",
            gmdate('Y-m-d H:i:s'),
            strtoupper((string) $level),
            'nexus',
            $this->interpolate((string) $message, $context),
            $context === [] ? '' : json_encode($this->redact($context), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        );

        @file_put_contents($file, $entry, FILE_APPEND | LOCK_EX);

        if (is_file($file) && filesize($file) > 20 * 1024 * 1024) {
            @rename($file, $file . '.1');
        }
    }

    private function interpolate(string $message, array $context): string
    {
        $replacements = [];

        foreach ($context as $key => $value) {
            if (is_scalar($value) || $value instanceof Stringable) {
                $replacements['{' . $key . '}'] = (string) $value;
            }
        }

        return strtr($message, $replacements);
    }

    private function redact(array $context): array
    {
        foreach ($context as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::REDACTED_KEYS, true)) {
                $context[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $context[$key] = $this->redact($value);
            } elseif ($value instanceof Throwable) {
                $context[$key] = [
                    'class' => get_class($value),
                    'message' => $value->getMessage(),
                    'file' => $value->getFile() . ':' . $value->getLine(),
                ];
            }
        }

        return $context;
    }

    private function shouldLog(string $level): bool
    {
        $levels = ['debug' => 0, 'info' => 1, 'notice' => 2, 'warning' => 3, 'error' => 4, 'critical' => 5, 'alert' => 6, 'emergency' => 7];
        $minimum = $levels[strtolower($this->minLevel)] ?? 0;
        $current = $levels[strtolower($level)] ?? 1;

        return $current >= $minimum;
    }
}
