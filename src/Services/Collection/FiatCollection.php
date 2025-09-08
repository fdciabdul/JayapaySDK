<?php

namespace Taqin\Jayapay\Services\Collection;

use Taqin\Jayapay\Core\Client;
use Taqin\Jayapay\Exceptions\ApiException;
use Taqin\Jayapay\Exceptions\ValidationException;

/**
 * Fiat Currency Collection Service
 *
 * Handles fiat currency collection orders (orderType = 0)
 */
class FiatCollection
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Create a fiat currency collection order
     *
     * @param array $params Order parameters
     * @return array Response data
     * @throws ValidationException
     * @throws ApiException
     */
    public function createOrder(array $params): array
    {
        $this->validateOrderParams($params);

        // Set required parameters
        $requestParams = array_merge($params, [
            'orderType' => '0', // Fiat currency
        ]);

        // Add timestamp if not provided
        if (!isset($requestParams['dateTime'])) {
            $requestParams['dateTime'] = date('YmdHis');
        }

        $response = $this->client->post('gateway/prepaidOrder', $requestParams);

        // Verify response signature if present
        if (isset($response['platSign'])) {
            $this->client->verifyResponseSignature($response);
        }

        return $response;
    }

    /**
     * Validate order parameters
     *
     * @param array $params
     * @throws ValidationException
     */
    private function validateOrderParams(array $params): void
    {
        $required = [
            'orderNum',
            'payMoney',
            'productDetail',
            'notifyUrl',
            'expiryPeriod',
            'name',
            'email',
            'phone'
        ];

        $errors = [];
        foreach ($required as $field) {
            if (!isset($params[$field]) || empty($params[$field])) {
                $errors[] = "Field '{$field}' is required";
            }
        }

        // Validate payMoney is numeric and positive
        if (isset($params['payMoney']) && (!is_numeric($params['payMoney']) || $params['payMoney'] <= 0)) {
            $errors[] = 'payMoney must be a positive number';
        }

        // Validate expiryPeriod is numeric and positive
        if (isset($params['expiryPeriod']) && (!is_numeric($params['expiryPeriod']) || $params['expiryPeriod'] <= 0)) {
            $errors[] = 'expiryPeriod must be a positive number';
        }

        // Validate email format
        if (isset($params['email']) && !filter_var($params['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'email must be a valid email address';
        }

        // Validate phone format (basic validation)
        if (isset($params['phone']) && !preg_match('/^[0-9+\-\s()]+$/', $params['phone'])) {
            $errors[] = 'phone contains invalid characters';
        }

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }
    }

    /**
     * Get supported payment methods
     *
     * @return array List of supported payment methods
     */
    public function getSupportedMethods(): array
    {
        return [
            'BCA',
            'MANDIRI',
            'PERMATA',
            'CIMB',
            'BNI',
            'MAYBANK',
            'DANAMON',
            'BRI',
            'BSI',
            'BNC',
            'OVO',
            'DANA',
            'LINKAJA',
            'SHOPEEPAY',
            'QRIS',
            'GOPAY_QRIS',
            'ALFAMART',
            'TRANSFER_BCA'
        ];
    }
}