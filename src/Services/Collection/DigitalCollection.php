<?php

namespace Taqin\Jayapay\Services\Collection;

use Taqin\Jayapay\Core\Client;
use Taqin\Jayapay\Exceptions\ApiException;
use Taqin\Jayapay\Exceptions\ValidationException;

/**
 * Digital Currency Collection Service
 *
 * Handles digital currency collection orders (orderType = 1)
 */
class DigitalCollection
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Create a digital currency collection order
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
            'orderType' => '1', // Digital currency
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
            'mchUserId',
            'payMoney',
            'notifyUrl',
            'expiryPeriod',
            'name',
            'email',
            'phone'
        ];

        // For ordered mode, orderNum is required
        if (isset($params['orderVersion']) &&
            in_array($params['orderVersion'], ['v1.0', 'v3.0'])) {
            $required[] = 'orderNum';
        }

        $errors = [];
        foreach ($required as $field) {
            if (!isset($params[$field]) || empty($params[$field])) {
                $errors[] = "Field '{$field}' is required";
            }
        }

        // Validate payMoney supports decimals up to 6 places
        if (isset($params['payMoney']) &&
            (!is_numeric($params['payMoney']) || $params['payMoney'] <= 0 ||
             strlen(substr(strrchr($params['payMoney'], "."), 1)) > 6)) {
            $errors[] = 'payMoney must be a positive number with max 6 decimal places';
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

        // Validate method if provided
        if (isset($params['method']) && !in_array($params['method'], $this->getSupportedMethods())) {
            $errors[] = 'method must be a supported digital currency';
        }

        // Validate currency and netWork if method is specified
        if (isset($params['method'])) {
            if (!isset($params['currency'])) {
                $errors[] = 'currency is required when method is specified';
            }
            if (!isset($params['netWork'])) {
                $errors[] = 'netWork is required when method is specified';
            }
        }

        // Validate orderVersion
        if (isset($params['orderVersion']) &&
            !in_array($params['orderVersion'], ['v1.0', 'v2.0', 'v3.0', 'v4.0'])) {
            $errors[] = 'orderVersion must be v1.0, v2.0, v3.0, or v4.0';
        }

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }
    }

    /**
     * Get supported digital currencies
     *
     * @return array List of supported digital currencies
     */
    public function getSupportedMethods(): array
    {
        return [
            'USDT',
            'BTC',
            'ETH',
            'TRX'
        ];
    }

    /**
     * Get supported networks
     *
     * @return array List of supported networks
     */
    public function getSupportedNetworks(): array
    {
        return [
            'TRC20',
            'BEP20',
            'OMNI',
            'ERC20'
        ];
    }

    /**
     * Get supported order versions
     *
     * @return array List of supported order versions with descriptions
     */
    public function getSupportedOrderVersions(): array
    {
        return [
            'v1.0' => 'Ordered mode - display payment address only',
            'v2.0' => 'No order mode - display payment address only',
            'v3.0' => 'Ordered mode - display QR code and payment address',
            'v4.0' => 'No order mode - display QR code and payment address'
        ];
    }
}