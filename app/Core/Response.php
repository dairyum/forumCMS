<?php

declare(strict_types=1);

namespace App\Core;

/**
 * HTTP response value object.
 */
class Response
{
    /** @var array<string, string> */
    private array $headers = [];

    public function __construct(
        private string $content = '',
        private int $status = 200,
        array $headers = []
    ) {
        $this->headers = $headers;

        if (!isset($this->headers['Content-Type'])) {
            $this->headers['Content-Type'] = 'text/html; charset=UTF-8';
        }
    }

    public static function html(string $content, int $status = 200): self
    {
        return new self($content, $status, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    public static function json(mixed $data, int $status = 200, array $headers = []): self
    {
        $payload = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return new self(
            $payload === false ? '{"error":"JSON encoding failed"}' : $payload,
            $status,
            array_merge([
                'Content-Type' => 'application/json; charset=UTF-8',
                'Cache-Control' => 'no-store, private',
            ], $headers)
        );
    }

    public static function redirect(string $location, int $status = 302): self
    {
        if (!preg_match('#^(https?://|/)#i', $location)) {
            $location = '/' . ltrim($location, '/');
        }

        return new self('', $status, [
            'Location' => $location,
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    public static function noContent(int $status = 204): self
    {
        return new self('', $status, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function withHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;

        return $this;
    }

    public function withHeaders(array $headers): self
    {
        foreach ($headers as $name => $value) {
            $this->withHeader((string) $name, (string) $value);
        }

        return $this;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function setStatus(int $status): self
    {
        $this->status = $status;

        return $this;
    }

    public function content(): string
    {
        return $this->content;
    }

    public function setContent(string $content): self
    {
        $this->content = $content;

        return $this;
    }

    /** @return array<string, string> */
    public function headers(): array
    {
        return $this->headers;
    }

    public function send(): void
    {
        if (headers_sent()) {
            echo $this->content;

            return;
        }

        http_response_code($this->status);

        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value, true);
        }

        echo $this->content;
    }
}
