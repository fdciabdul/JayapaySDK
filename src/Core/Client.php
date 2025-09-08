<?php

namespace Taqin\Jayapay\Core;

use Taqin\Jayapay\Exceptions\ApiException;
use Taqin\Jayapay\Exceptions\SignatureException;

/**
 * Base HTTP client for JayaPay API communication
 */
class Client
{
    private Config $config;

    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    /**
     * Send POST request to JayaPay API
     *
     * @param string $endpoint API endpoint
     * @param array $params Request parameters
     * @return array Response data
     * @throws ApiException
     * @throws SignatureException
     */
    public function post(string $endpoint, array $params): array
    {
        // Add merchant code if not present
        if (!isset($params['merchantCode'])) {
            $params['merchantCode'] = $this->config->getMerchantCode();
        }

        // Generate signature
        $signature = Signature::generate($params, $this->config->getPrivateKey());
        $params['sign'] = $signature;

        // Convert to JSON
        $jsonData = json_encode($params);
        if ($jsonData === false) {
            throw new ApiException('Failed to encode request data to JSON');
        }

        // Send HTTP request
        $response = $this->sendRequest($endpoint, $jsonData);

        // Parse response
        $responseData = json_decode($response, true);
        if ($responseData === null) {
            throw new ApiException('Failed to decode response JSON');
        }

        // Check for API errors
        if (isset($responseData['platRespCode']) && $responseData['platRespCode'] !== 'SUCCESS') {
            throw new ApiException(
                $responseData['platRespMessage'] ?? 'API request failed',
                $responseData['platRespCode'] ?? '',
                $responseData['platRespMessage'] ?? null
            );
        }

        return $responseData;
    }

    /**
     * Send HTTP POST request
     *
     * @param string $endpoint API endpoint
     * @param string $jsonData JSON payload
     * @return string Response body
     * @throws ApiException
     */
    private function sendRequest(string $endpoint, string $jsonData): string
    {
        $url = $this->config->getEndpoint($endpoint);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($jsonData)
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->config->getTimeout() ?? 30);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        curl_close($ch);

        if ($response === false) {
            throw new ApiException('HTTP request failed: ' . $error);
        }

        if ($httpCode !== 200) {
            throw new ApiException("HTTP request failed with status code {$httpCode}", (string)$httpCode);
        }

        return $response;
    }

    /**
     * Verify response signature
     *
     * @param array $response Response data
     * @return bool True if signature is valid
     * @throws SignatureException
     */
    public function verifyResponseSignature(array $response): bool
    {
        if (!isset($response['platSign'])) {
            return false;
        }

        return Signature::verify($response, $this->config->getPublicKey(), $response['platSign']);
    }
}