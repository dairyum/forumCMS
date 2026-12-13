<?php

declare(strict_types=1);

namespace App\Exceptions;

class HttpException extends NexusException
{
    public function __construct(
        private readonly int $statusCode,
        string $message = '',
        private readonly array $headers = []
    ) {
        parent::__construct($message !== '' ? $message : self::defaultMessage($statusCode));
    }

    public static function defaultMessage(int $status): string
    {
        return match ($status) {
            400 => 'Bad Request',
            401 => 'Unauthorized',
            403 => 'Forbidden',
            404 => 'Not Found',
            405 => 'Method Not Allowed',
            419 => 'Page Expired',
            422 => 'Unprocessable Entity',
            429 => 'Too Many Requests',
            500 => 'Internal Server Error',
            503 => 'Service Unavailable',
            default => 'HTTP Error',
        };
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    /** @return array<string, string> */
    public function headers(): array
    {
        return $this->headers;
    }
}
