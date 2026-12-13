<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Logger;
use Symfony\Component\Mailer\Mailer as SymfonyMailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Throwable;

/**
 * SMTP mail sender built on symfony/mailer. When no SMTP host is configured
 * (local installs), messages are written as .eml files to storage/logs/mail
 * so developers can inspect them without a mail server.
 */
class Mailer
{
    public function __construct(
        private readonly Config $config,
        private readonly Logger $logger
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function sendTemplate(string $to, string $template, array $data = [], ?string $subject = null): bool
    {
        $html = $this->renderTemplate($template . '.html', $data);
        $text = $this->renderTemplate($template . '.text', $data);
        $subject ??= (string) ($data['subject'] ?? $this->config->get('app.name', 'NexusForum'));

        return $this->send($to, $subject, $html, $text);
    }

    public function send(string $to, string $subject, string $html, string $text = ''): bool
    {
        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            $this->logger->warning('Mail rejected: invalid recipient.', ['to' => $to]);

            return false;
        }

        $subject = trim(preg_replace('/[\r\n]+/', ' ', $subject) ?? $subject);

        try {
            $fromAddress = (string) $this->config->get('mail.from_address', '');

            if (filter_var($fromAddress, FILTER_VALIDATE_EMAIL) === false) {
                $host = parse_url((string) $this->config->get('app.url', 'http://localhost'), PHP_URL_HOST) ?: 'localhost';
                $fromAddress = 'no-reply@' . $host;
            }

            $email = (new Email())
                ->from(new Address(
                    $fromAddress,
                    (string) $this->config->get('mail.from_name', $this->config->get('app.name', 'NexusForum'))
                ))
                ->to($to)
                ->subject($subject)
                ->html($html);

            if ($text !== '') {
                $email->text($text);
            }

            $driver = (string) $this->config->get('mail.driver', 'smtp');
            $host = (string) $this->config->get('mail.host', '');

            if ($driver !== 'smtp' || $host === '' || !class_exists(SymfonyMailer::class)) {
                return $this->writeToDisk($email, $to);
            }

            $scheme = (string) $this->config->get('mail.encryption', 'tls') === 'ssl' ? 'smtps' : 'smtp';
            $username = rawurlencode((string) $this->config->get('mail.username', ''));
            $password = rawurlencode((string) $this->config->get('mail.password', ''));
            $host = (string) $this->config->get('mail.host', '');
            $auth = $username !== '' ? $username . ':' . $password . '@' : '';
            $dsn = $scheme . '://' . $auth . $host . ':' . (int) $this->config->get('mail.port', 587) . '?verify_peer=1';
            (new SymfonyMailer($transport))->send($email);

            return true;
        } catch (Throwable $exception) {
            $this->logger->error('Mail delivery failed: {message}', [
                'message' => $exception->getMessage(),
                'to' => $to,
            ]);

            return false;
        }
    }

    public function test(string $to): bool
    {
        return $this->send(
            $to,
            __('mail.test.subject', ['site' => (string) config('app.name')]),
            '<p>' . e(__('mail.test.body')) . '</p>',
            __('mail.test.body')
        );
    }

    private function renderTemplate(string $template, array $data): string
    {
        $path = base_path('resources/emails/' . $template . '.php');

        if (!is_file($path)) {
            if (str_ends_with($template, '.text')) {
                return trim(strip_tags((string) ($data['body'] ?? '')));
            }

            return '<div>' . (string) ($data['body'] ?? '') . '</div>';
        }

        $renderer = static function (string $__path, array $__data): string {
            extract($__data, EXTR_SKIP);
            ob_start();

            try {
                require $__path;

                return (string) ob_get_clean();
            } catch (Throwable $exception) {
                ob_end_clean();

                throw $exception;
            }
        };

        return $renderer($path, $data);
    }

    private function writeToDisk(Email $email, string $to): bool
    {
        $directory = storage_path('logs/mail');

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            $this->logger->warning('Mail log directory is not writable.');

            return false;
        }

        $file = $directory . '/' . gmdate('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.eml';
        $from = $email->getFrom()[0] ?? null;
        $fromText = $from instanceof Address ? $from->getAddress() : '';
        $contents = 'To: ' . $to . "\n"
            . 'Subject: ' . $email->getSubject() . "\n"
            . 'From: ' . $fromText . "\n\n"
            . ($email->getHtmlBody() ?? '');

        $written = file_put_contents($file, $contents, LOCK_EX) !== false;

        if ($written) {
            $this->logger->info('Mail written to disk (no SMTP configured).', ['file' => basename($file), 'to' => $to]);
        }

        return $written;
    }
}
