<?php

namespace Taqin\Jayapay\Services\Query;

use Taqin\Jayapay\Core\Client;
use Taqin\Jayapay\Exceptions\ApiException;
use Taqin\Jayapay\Exceptions\ValidationException;

/**
 * Order Query Service
 *
 * Handles order status queries for both collection and payment orders
 */
class OrderQuery
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Query collection order status
     *
     * @param array $params Query parameters
     * @return array Query response data
     * @throws ValidationException
     * @throws ApiException
     */
    public function queryCollectionOrder(array $params): array
    {
        $this->validateQueryParams($params, 'ORDER_QUERY');

        $requestParams = array_merge($params, [
            'queryType' => 'ORDER_QUERY'
        ]);

        // Add timestamp if not provided
        if (!isset($requestParams['dateTime'])) {
            $requestParams['dateTime'] = date('YmdHis');
        }

        $response = $this->client->post('gateway/query', $requestParams);

        return $response;
    }

    /**
     * Query payment order status
     *
     * @param array $params Query parameters
     * @return array Query response data
     * @throws ValidationException
     * @throws ApiException
     */
    public function queryPaymentOrder(array $params): array
    {
        $this->validateQueryParams($params, 'CASH_QUERY');

        $requestParams = array_merge($params, [
            'queryType' => 'CASH_QUERY'
        ]);

        // Add timestamp if not provided
        if (!isset($requestParams['dateTime'])) {
            $requestParams['dateTime'] = date('YmdHis');
        }

        $response = $this->client->post('gateway/query', $requestParams);

        return $response;
    }

    /**
     * Query order by merchant order number
     *
     * @param string $orderNum Merchant order number
     * @param string $queryType Query type (ORDER_QUERY or CASH_QUERY)
     * @return array Query response data
     * @throws ValidationException
     * @throws ApiException
     */
    public function queryByOrderNum(string $orderNum, string $queryType = 'ORDER_QUERY'): array
    {
        if (!in_array($queryType, ['ORDER_QUERY', 'CASH_QUERY'])) {
            throw new ValidationException(['queryType must be ORDER_QUERY or CASH_QUERY']);
        }

        return $this->queryCollectionOrder([
            'orderNum' => $orderNum,
            'queryType' => $queryType
        ]);
    }

    /**
     * Query order by platform order number
     *
     * @param string $platOrderNum Platform order number
     * @param string $queryType Query type (ORDER_QUERY or CASH_QUERY)
     * @return array Query response data
     * @throws ValidationException
     * @throws ApiException
     */
    public function queryByPlatOrderNum(string $platOrderNum, string $queryType = 'ORDER_QUERY'): array
    {
        if (!in_array($queryType, ['ORDER_QUERY', 'CASH_QUERY'])) {
            throw new ValidationException(['queryType must be ORDER_QUERY or CASH_QUERY']);
        }

        return $this->queryCollectionOrder([
            'platOrderNum' => $platOrderNum,
            'queryType' => $queryType
        ]);
    }

    /**
     * Validate query parameters
     *
     * @param array $params
     * @param string $queryType
     * @throws ValidationException
     */
    private function validateQueryParams(array $params, string $queryType): void
    {
        // Either orderNum or platOrderNum must be provided
        if (!isset($params['orderNum']) && !isset($params['platOrderNum'])) {
            throw new ValidationException(['Either orderNum or platOrderNum must be provided']);
        }

        // Validate orderNum if provided
        if (isset($params['orderNum']) && empty($params['orderNum'])) {
            throw new ValidationException(['orderNum cannot be empty']);
        }

        // Validate platOrderNum if provided
        if (isset($params['platOrderNum']) && empty($params['platOrderNum'])) {
            throw new ValidationException(['platOrderNum cannot be empty']);
        }

        // Validate queryType
        if (!in_array($queryType, ['ORDER_QUERY', 'CASH_QUERY'])) {
            throw new ValidationException(['queryType must be ORDER_QUERY or CASH_QUERY']);
        }
    }

    /**
     * Get order status descriptions
     *
     * @return array Status descriptions for collection orders
     */
    public function getCollectionStatusDescriptions(): array
    {
        return [
            'INIT_ORDER' => 'Order initialization',
            'NO_PAY' => 'Not paid',
            'SUCCESS' => 'Payment successful',
            'PAY_CANCEL' => 'Cancelled',
            'PAY_ERROR' => 'Payment failed'
        ];
    }

    /**
     * Get payment status descriptions
     *
     * @return array Status descriptions for payment orders
     */
    public function getPaymentStatusDescriptions(): array
    {
        return [
            '0' => 'Pending',
            '1' => 'Processing',
            '2' => 'Payment successful',
            '4' => 'Payment failed',
            '5' => 'Bank payment in progress'
        ];
    }
}