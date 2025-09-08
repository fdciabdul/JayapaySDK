<?php

namespace Taqin\Jayapay\Services\Payment;

use Taqin\Jayapay\Core\Client;
use Taqin\Jayapay\Exceptions\ApiException;
use Taqin\Jayapay\Exceptions\ValidationException;

/**
 * Digital Currency Payment Service
 *
 * Handles digital currency payment orders (orderType = 1)
 */
class DigitalPayment
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Create a digital currency payment order
     *
     * @param array $params Payment parameters
     * @return array Response data
     * @throws ValidationException
     * @throws ApiException
     */
    public function createPayment(array $params): array
    {
        $this->validatePaymentParams($params);

        // Set required parameters
        $requestParams = array_merge($params, [
            'orderType' => '1', // Digital currency
        ]);

        // Add timestamp if not provided
        if (!isset($requestParams['dateTime'])) {
            $requestParams['dateTime'] = date('YmdHis');
        }

        $response = $this->client->post('gateway/cash', $requestParams);

        // Verify response signature if present
        if (isset($response['platSign'])) {
            $this->client->verifyResponseSignature($response);
        }

        return $response;
    }

    /**
     * Validate payment parameters
     *
     * @param array $params
     * @throws ValidationException
     */
    private function validatePaymentParams(array $params): void
    {
        $required = [
            'orderNum',
            'money',
            'feeType',
            'method',
            'currency',
            'netWork',
            'inAddress',
            'name',
            'mobile',
            'email',
            'notifyUrl'
        ];

        $errors = [];
        foreach ($required as $field) {
            if (!isset($params[$field]) || $params[$field] === '') {
                $errors[] = "Field '{$field}' is required";
            }
        }

        // Validate money supports decimals up to 6 places
        if (isset($params['money'])) {
            if (!is_numeric($params['money']) || $params['money'] <= 0) {
                $errors[] = 'money must be a positive number';
            } elseif (strlen(substr(strrchr($params['money'], "."), 1)) > 6) {
                $errors[] = 'money must have max 6 decimal places';
            }
        }

        // Validate feeType
        if (isset($params['feeType']) && !in_array($params['feeType'], ['0', '1'])) {
            $errors[] = 'feeType must be 0 (deducted from order) or 1 (calculated separately)';
        }

        // Validate method
        if (isset($params['method']) && !in_array($params['method'], $this->getSupportedMethods())) {
            $errors[] = 'method must be a supported digital currency';
        }

        // Validate currency matches method
        if (isset($params['method']) && isset($params['currency'])) {
            $methodToCurrency = [
                'USDT' => 'USDT',
                'BTC' => 'BTC',
                'ETH' => 'ETH',
                'TRX' => 'TRX'
            ];

            if (isset($methodToCurrency[$params['method']]) &&
                $methodToCurrency[$params['method']] !== $params['currency']) {
                $errors[] = 'currency must match the selected method';
            }
        }

        // Validate netWork
        if (isset($params['netWork']) && !in_array($params['netWork'], $this->getSupportedNetworks())) {
            $errors[] = 'netWork must be a supported network';
        }

        // Validate email format
        if (isset($params['email']) && !filter_var($params['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'email must be a valid email address';
        }

        // Validate mobile format (basic validation)
        if (isset($params['mobile']) && !preg_match('/^[0-9+\-\s()]+$/', $params['mobile'])) {
            $errors[] = 'mobile contains invalid characters';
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
     * Get network recommendations for currencies
     *
     * @return array Recommended networks for each currency
     */
    public function getRecommendedNetworks(): array
    {
        return [
            'USDT' => ['TRC20', 'BEP20', 'OMNI', 'ERC20'],
            'BTC' => ['OMNI'],
            'ETH' => ['ERC20'],
            'TRX' => ['TRC20']
        ];
    }
}