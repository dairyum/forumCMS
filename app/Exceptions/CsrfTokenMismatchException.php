<?php

declare(strict_types=1);

namespace App\Exceptions;

class CsrfTokenMismatchException extends HttpException
{
    public function __construct(string $message = 'Page Expired')
    {
        parent::__construct(419, $message);
    }
}
