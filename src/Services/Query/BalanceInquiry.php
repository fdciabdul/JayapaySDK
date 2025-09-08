<?php

namespace Taqin\Jayapay\Services\Query;

use Taqin\Jayapay\Core\Client;
use Taqin\Jayapay\Exceptions\ApiException;
use Taqin\Jayapay\Exceptions\ValidationException;

/**
 * Account Balance Inquiry Service
 *
 * Handles account balance queries
 */
class BalanceInquiry
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Get account balance
     *
     * @param array $params Balance inquiry parameters
     * @return array Balance response data
     * @throws ValidationException
     * @throws ApiException
     */
    public function getBalance(array $params = []): array
    {
        $this->validateBalanceParams($params);

        $response = $this->client->post('gateway/interface/getBalance', $params);

        return $response;
    }

    /**
     * Get balance for specific currency
     *
     * @param string $currency Currency code (e.g., 'IDR', 'USDT')
     * @return array Balance response data
     * @throws ValidationException
     * @throws ApiException
     */
    public function getBalanceByCurrency(string $currency): array
    {
        return $this->getBalance(['currency' => $currency]);
    }

    /**
     * Get all balances
     *
     * @return array Balance response data for all currencies
     * @throws ApiException
     */
    public function getAllBalances(): array
    {
        return $this->getBalance();
    }

    /**
     * Validate balance inquiry parameters
     *
     * @param array $params
     * @throws ValidationException
     */
    private function validateBalanceParams(array $params): void
    {
        // Validate currency if provided
        if (isset($params['currency']) && !in_array($params['currency'], $this->getSupportedCurrencies())) {
            throw new ValidationException(['currency must be a supported currency code']);
        }
    }

    /**
     * Get supported currencies for balance inquiry
     *
     * @return array List of supported currencies
     */
    public function getSupportedCurrencies(): array
    {
        return [
            'IDR',
            'USDT',
            'BTC',
            'ETH',
            'TRX'
        ];
    }

    /**
     * Parse balance response data
     *
     * @param array $response Raw response data
     * @return array Parsed balance data
     */
    public function parseBalanceData(array $response): array
    {
        if (!isset($response['data']) || !is_array($response['data'])) {
            return [];
        }

        $balances = [];
        foreach ($response['data'] as $balance) {
            $balances[] = [
                'merchant_id' => $balance['mchId'] ?? null,
                'merchant_name' => $balance['mchName'] ?? null,
                'merchant_number' => $balance['mchNo'] ?? null,
                'country' => $balance['country'] ?? null,
                'currency' => $balance['currency'] ?? null,
                'available_balance' => $balance['balance'] ?? '0.00',
                'frozen_balance' => $balance['freeze'] ?? '0.00',
                'pending_settlement' => $balance['waitingSettleAmount'] ?? '0.00',
                'frozen_pending_settlement' => $balance['freezeWaitingSettleAmount'] ?? '0.00',
                'total_amount' => $balance['totalAmount'] ?? '0.00'
            ];
        }

        return $balances;
    }

    /**
     * Get balance summary for a specific currency
     *
     * @param array $response Raw response data
     * @param string $currency Currency code
     * @return array|null Balance data for the currency or null if not found
     */
    public function getBalanceForCurrency(array $response, string $currency): ?array
    {
        $balances = $this->parseBalanceData($response);

        foreach ($balances as $balance) {
            if ($balance['currency'] === $currency) {
                return $balance;
            }
        }

        return null;
    }

    /**
     * Calculate total available balance across all currencies
     *
     * @param array $response Raw response data
     * @return string Total available balance
     */
    public function getTotalAvailableBalance(array $response): string
    {
        $balances = $this->parseBalanceData($response);
        $total = '0.00';

        foreach ($balances as $balance) {
            $total = bcadd($total, $balance['available_balance'], 2);
        }

        return $total;
    }
}