<?php

declare(strict_types=1);

namespace App\Exceptions;

class ValidationException extends NexusException
{
    /** @param array<string, array<int, string>> $errors */
    public function __construct(
        private readonly array $errors,
        string $message = 'The given data was invalid.'
    ) {
        parent::__construct($message);
    }

    /** @return array<string, array<int, string>> */
    public function errors(): array
    {
        return $this->errors;
    }
}
