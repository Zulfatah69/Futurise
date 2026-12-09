<?php

namespace App\Exceptions;

use RuntimeException;

class DomainException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 422,
        public readonly mixed $data = null,
    ) {
        parent::__construct($message, $statusCode);
    }
}
