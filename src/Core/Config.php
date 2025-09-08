<?php

namespace Taqin\Jayapay\Core;

/**
 * Configuration class for JayaPay SDK
 */
class Config
{
    private string $merchantCode;
    private string $privateKey;
    private string $publicKey;
    private string $baseUrl;
    private bool $sandbox;
    private ?int $timeout;

    public function __construct(
        string $merchantCode,
        string $privateKey,
        string $publicKey,
        bool $sandbox = false,
        ?int $timeout = 30
    ) {
        $this->merchantCode = $merchantCode;
        $this->privateKey = $privateKey;
        $this->publicKey = $publicKey;
        $this->sandbox = $sandbox;
        $this->timeout = $timeout;

        $this->baseUrl = $sandbox
            ? 'https://sandbox.openapi.jayapayment.com'
            : 'https://openapi.jayapayment.com';
    }

    public function getMerchantCode(): string
    {
        return $this->merchantCode;
    }

    public function getPrivateKey(): string
    {
        return $this->privateKey;
    }

    public function getPublicKey(): string
    {
        return $this->publicKey;
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    public function isSandbox(): bool
    {
        return $this->sandbox;
    }

    public function getTimeout(): ?int
    {
        return $this->timeout;
    }

    /**
     * Get full API endpoint URL
     */
    public function getEndpoint(string $path): string
    {
        return rtrim($this->baseUrl, '/') . '/' . ltrim($path, '/');
    }
}