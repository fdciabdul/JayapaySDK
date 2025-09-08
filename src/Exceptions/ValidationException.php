<?php

namespace Taqin\Jayapay\Exceptions;

/**
 * Exception thrown when input validation fails
 */
class ValidationException extends \Exception
{
    private array $errors;

    public function __construct(array $errors = [], string $message = 'Validation failed', int $code = 0, \Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
        $this->errors = $errors;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}