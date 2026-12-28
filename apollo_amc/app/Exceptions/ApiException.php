<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Domain/API exception rendered into the standard error envelope.
 */
class ApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $status = 400,
        public readonly array $errors = [],
    ) {
        parent::__construct($message, $status);
    }

    public static function unauthenticated(string $message = 'Unauthenticated.'): self
    {
        return new self($message, 401);
    }

    public static function forbidden(string $message = 'You are not authorised to perform this action.'): self
    {
        return new self($message, 403);
    }

    public static function conflict(string $message): self
    {
        return new self($message, 409);
    }

    public static function validation(array $errors, string $message = 'Validation failed.'): self
    {
        return new self($message, 422, $errors);
    }
}
