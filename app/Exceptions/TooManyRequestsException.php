<?php

declare(strict_types=1);

namespace App\Exceptions;

class TooManyRequestsException extends HttpException
{
    public function __construct(string $message = 'Too Many Requests', int $retryAfter = 60)
    {
        parent::__construct(429, $message, ['Retry-After' => (string) $retryAfter]);
    }
}
