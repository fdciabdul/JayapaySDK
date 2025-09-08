<?php

namespace Taqin\Jayapay\Exceptions;

/**
 * Exception thrown when API operations fail
 */
class ApiException extends \Exception
{
    private string $responseCode;
    private ?string $responseMessage;

    public function __construct(
        string $message = '',
        string $responseCode = '',
        ?string $responseMessage = null,
        int $code = 0,
        \Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
        $this->responseCode = $responseCode;
        $this->responseMessage = $responseMessage;
    }

    public function getResponseCode(): string
    {
        return $this->responseCode;
    }

    public function getResponseMessage(): ?string
    {
        return $this->responseMessage;
    }
}