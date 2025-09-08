<?php

namespace Taqin\Jayapay\Core;

use Taqin\Jayapay\Exceptions\SignatureException;

/**
 * RSA Signature utilities for JayaPay API
 *
 * Handles signature generation and verification using RSA encryption
 * as specified in the JayaPay API documentation.
 */
class Signature
{
    /**
     * Generate signature for request parameters
     *
     * @param array $params Request parameters
     * @param string $privateKey Merchant's private key (PKCS8 format)
     * @return string Base64 encoded signature
     * @throws SignatureException
     */
    public static function generate(array $params, string $privateKey): string
    {
        try {
            // Sort parameters by key in ASCII order
            ksort($params);

            // Concatenate parameter values (excluding keys)
            $paramsString = '';
            foreach ($params as $value) {
                $paramsString .= $value;
            }

            // Encrypt using private key
            return self::privateEncrypt($paramsString, $privateKey);
        } catch (\Exception $e) {
            throw new SignatureException('Failed to generate signature: ' . $e->getMessage());
        }
    }

    /**
     * Verify signature from response or notification
     *
     * @param array $params Response/notification parameters
     * @param string $publicKey Platform's public key
     * @param string $signature Base64 encoded signature to verify
     * @return bool True if signature is valid
     * @throws SignatureException
     */
    public static function verify(array $params, string $publicKey, string $signature): bool
    {
        try {
            // Remove signature from params if present
            unset($params['platSign']);

            // Sort parameters by key in ASCII order
            ksort($params);

            // Concatenate parameter values
            $paramsString = '';
            foreach ($params as $value) {
                $paramsString .= $value;
            }

            // Decrypt signature using public key
            $decryptedSignature = self::publicDecrypt($signature, $publicKey);

            // Compare with concatenated string
            return $paramsString === $decryptedSignature;
        } catch (\Exception $e) {
            throw new SignatureException('Failed to verify signature: ' . $e->getMessage());
        }
    }

    /**
     * Encrypt data using private key
     *
     * @param string $data Data to encrypt
     * @param string $privateKey Private key string
     * @return string Base64 encoded encrypted data
     * @throws SignatureException
     */
    private static function privateEncrypt(string $data, string $privateKey): string
    {
        // Format private key for OpenSSL
        $formattedKey = "-----BEGIN PRIVATE KEY-----\n" .
                       $privateKey . "\n" .
                       "-----END PRIVATE KEY-----";

        $privateKeyResource = openssl_pkey_get_private($formattedKey);
        if (!$privateKeyResource) {
            throw new SignatureException('Invalid private key');
        }

        $encrypted = '';
        $chunkSize = 117; // RSA key size / 8 - 11 for padding

        // Split data into chunks and encrypt each
        foreach (str_split($data, $chunkSize) as $chunk) {
            if (!openssl_private_encrypt($chunk, $encryptedChunk, $privateKeyResource)) {
                throw new SignatureException('Private key encryption failed');
            }
            $encrypted .= $encryptedChunk;
        }

        openssl_free_key($privateKeyResource);

        return base64_encode($encrypted);
    }

    /**
     * Decrypt data using public key
     *
     * @param string $data Base64 encoded encrypted data
     * @param string $publicKey Public key string
     * @return string Decrypted data
     * @throws SignatureException
     */
    private static function publicDecrypt(string $data, string $publicKey): string
    {
        // Format public key for OpenSSL
        $formattedKey = "-----BEGIN PUBLIC KEY-----\n" .
                       $publicKey . "\n" .
                       "-----END PUBLIC KEY-----";

        $publicKeyResource = openssl_pkey_get_public($formattedKey);
        if (!$publicKeyResource) {
            throw new SignatureException('Invalid public key');
        }

        $decrypted = '';
        $encrypted = base64_decode($data);
        $chunkSize = 128; // RSA key size / 8

        // Split encrypted data into chunks and decrypt each
        foreach (str_split($encrypted, $chunkSize) as $chunk) {
            if (!openssl_public_decrypt($chunk, $decryptedChunk, $publicKeyResource)) {
                throw new SignatureException('Public key decryption failed');
            }
            $decrypted .= $decryptedChunk;
        }

        openssl_free_key($publicKeyResource);

        return $decrypted;
    }
}