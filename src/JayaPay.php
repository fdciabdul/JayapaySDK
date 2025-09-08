<?php

namespace Taqin\Jayapay;

use Taqin\Jayapay\Core\Client;
use Taqin\Jayapay\Core\Config;
use Taqin\Jayapay\Services\Collection\FiatCollection;
use Taqin\Jayapay\Services\Collection\DigitalCollection;
use Taqin\Jayapay\Services\Payment\FiatPayment;
use Taqin\Jayapay\Services\Payment\DigitalPayment;
use Taqin\Jayapay\Services\Query\OrderQuery;
use Taqin\Jayapay\Services\Query\AccountVerification;
use Taqin\Jayapay\Services\Query\BalanceInquiry;
use Taqin\Jayapay\Services\Notification\WebhookHandler;

/**
 * JayaPay PHP SDK
 *
 * Professional SDK for integrating with JayaPay payment gateway
 * Supports fiat and digital currency collections and payments
 *
 * @package Taqin\Jayapay
 */
class JayaPay
{
    private Config $config;
    private Client $client;

    // Service instances
    private ?FiatCollection $fiatCollection = null;
    private ?DigitalCollection $digitalCollection = null;
    private ?FiatPayment $fiatPayment = null;
    private ?DigitalPayment $digitalPayment = null;
    private ?OrderQuery $orderQuery = null;
    private ?AccountVerification $accountVerification = null;
    private ?BalanceInquiry $balanceInquiry = null;
    private ?WebhookHandler $webhookHandler = null;

    /**
     * Constructor
     *
     * @param string $merchantCode Your merchant code
     * @param string $privateKey Your private key (PKCS8 format)
     * @param string $publicKey Platform public key
     * @param bool $sandbox Whether to use sandbox environment
     * @param int $timeout Request timeout in seconds
     */
    public function __construct(
        string $merchantCode,
        string $privateKey,
        string $publicKey,
        bool $sandbox = false,
        int $timeout = 30
    ) {
        $this->config = new Config($merchantCode, $privateKey, $publicKey, $sandbox, $timeout);
        $this->client = new Client($this->config);
    }

    /**
     * Get fiat collection service
     *
     * @return FiatCollection
     */
    public function fiatCollection(): FiatCollection
    {
        if ($this->fiatCollection === null) {
            $this->fiatCollection = new FiatCollection($this->client);
        }
        return $this->fiatCollection;
    }

    /**
     * Get digital collection service
     *
     * @return DigitalCollection
     */
    public function digitalCollection(): DigitalCollection
    {
        if ($this->digitalCollection === null) {
            $this->digitalCollection = new DigitalCollection($this->client);
        }
        return $this->digitalCollection;
    }

    /**
     * Get fiat payment service
     *
     * @return FiatPayment
     */
    public function fiatPayment(): FiatPayment
    {
        if ($this->fiatPayment === null) {
            $this->fiatPayment = new FiatPayment($this->client);
        }
        return $this->fiatPayment;
    }

    /**
     * Get digital payment service
     *
     * @return DigitalPayment
     */
    public function digitalPayment(): DigitalPayment
    {
        if ($this->digitalPayment === null) {
            $this->digitalPayment = new DigitalPayment($this->client);
        }
        return $this->digitalPayment;
    }

    /**
     * Get order query service
     *
     * @return OrderQuery
     */
    public function orderQuery(): OrderQuery
    {
        if ($this->orderQuery === null) {
            $this->orderQuery = new OrderQuery($this->client);
        }
        return $this->orderQuery;
    }

    /**
     * Get account verification service
     *
     * @return AccountVerification
     */
    public function accountVerification(): AccountVerification
    {
        if ($this->accountVerification === null) {
            $this->accountVerification = new AccountVerification($this->client);
        }
        return $this->accountVerification;
    }

    /**
     * Get balance inquiry service
     *
     * @return BalanceInquiry
     */
    public function balanceInquiry(): BalanceInquiry
    {
        if ($this->balanceInquiry === null) {
            $this->balanceInquiry = new BalanceInquiry($this->client);
        }
        return $this->balanceInquiry;
    }

    /**
     * Get webhook handler
     *
     * @return WebhookHandler
     */
    public function webhookHandler(): WebhookHandler
    {
        if ($this->webhookHandler === null) {
            $this->webhookHandler = new WebhookHandler($this->config->getPublicKey());
        }
        return $this->webhookHandler;
    }

    /**
     * Get configuration
     *
     * @return Config
     */
    public function getConfig(): Config
    {
        return $this->config;
    }

    /**
     * Get HTTP client
     *
     * @return Client
     */
    public function getClient(): Client
    {
        return $this->client;
    }

    /**
     * Quick fiat collection order creation
     *
     * @param array $params Order parameters
     * @return array Response data
     */
    public function createFiatCollectionOrder(array $params): array
    {
        return $this->fiatCollection()->createOrder($params);
    }

    /**
     * Quick digital collection order creation
     *
     * @param array $params Order parameters
     * @return array Response data
     */
    public function createDigitalCollectionOrder(array $params): array
    {
        return $this->digitalCollection()->createOrder($params);
    }

    /**
     * Quick fiat payment creation
     *
     * @param array $params Payment parameters
     * @return array Response data
     */
    public function createFiatPayment(array $params): array
    {
        return $this->fiatPayment()->createPayment($params);
    }

    /**
     * Quick digital payment creation
     *
     * @param array $params Payment parameters
     * @return array Response data
     */
    public function createDigitalPayment(array $params): array
    {
        return $this->digitalPayment()->createPayment($params);
    }

    /**
     * Quick order query by order number
     *
     * @param string $orderNum Order number
     * @param string $queryType Query type
     * @return array Query response
     */
    public function queryOrder(string $orderNum, string $queryType = 'ORDER_QUERY'): array
    {
        return $this->orderQuery()->queryByOrderNum($orderNum, $queryType);
    }

    /**
     * Quick balance inquiry
     *
     * @param string|null $currency Currency code (optional)
     * @return array Balance data
     */
    public function getBalance(?string $currency = null): array
    {
        if ($currency) {
            return $this->balanceInquiry()->getBalanceByCurrency($currency);
        }
        return $this->balanceInquiry()->getAllBalances();
    }
}