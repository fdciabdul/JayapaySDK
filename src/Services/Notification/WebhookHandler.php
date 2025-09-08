<?php

namespace Taqin\Jayapay\Services\Notification;

use Taqin\Jayapay\Core\Signature;
use Taqin\Jayapay\Exceptions\SignatureException;

/**
 * Webhook Notification Handler
 *
 * Handles incoming webhook notifications and verifies their signatures
 */
class WebhookHandler
{
    private string $platformPublicKey;

    public function __construct(string $platformPublicKey)
    {
        $this->platformPublicKey = $platformPublicKey;
    }

    /**
     * Handle incoming webhook notification
     *
     * @param array $notificationData Raw notification data
     * @return array Parsed and verified notification data
     * @throws SignatureException
     */
    public function handleNotification(array $notificationData): array
    {
        // Verify signature
        $this->verifyNotificationSignature($notificationData);

        // Parse notification data
        return $this->parseNotification($notificationData);
    }

    /**
     * Verify notification signature
     *
     * @param array $notificationData
     * @throws SignatureException
     */
    private function verifyNotificationSignature(array $notificationData): void
    {
        if (!isset($notificationData['platSign'])) {
            throw new SignatureException('Notification signature is missing');
        }

        $isValid = Signature::verify(
            $notificationData,
            $this->platformPublicKey,
            $notificationData['platSign']
        );

        if (!$isValid) {
            throw new SignatureException('Notification signature verification failed');
        }
    }

    /**
     * Parse notification data
     *
     * @param array $notificationData
     * @return array Parsed notification
     */
    private function parseNotification(array $notificationData): array
    {
        return [
            'response_code' => $notificationData['code'] ?? null,
            'response_message' => $notificationData['msg'] ?? null,
            'status' => $notificationData['status'] ?? null,
            'platform_order_number' => $notificationData['platOrderNum'] ?? null,
            'merchant_order_number' => $notificationData['orderNum'] ?? null,
            'method' => $notificationData['method'] ?? null,
            'currency' => $notificationData['currency'] ?? null,
            'network' => $notificationData['netWork'] ?? null,
            'payment_amount' => $notificationData['payMoney'] ?? null,
            'fee_amount' => $notificationData['payFee'] ?? null,
            'customer_name' => $notificationData['name'] ?? null,
            'customer_email' => $notificationData['email'] ?? null,
            'customer_phone' => $notificationData['phone'] ?? null,
            'hash_code' => $notificationData['hashCode'] ?? null,
            'sending_address' => $notificationData['sendAddress'] ?? null,
            'special_status' => $notificationData['specialStatus'] ?? null,
            'platform_signature' => $notificationData['platSign'] ?? null,
            'merchant_user_id' => $notificationData['mchUserId'] ?? null,
            'deposit_address' => $notificationData['inAddress'] ?? null,
            'raw_data' => $notificationData
        ];
    }

    /**
     * Check if notification indicates successful payment
     *
     * @param array $parsedNotification
     * @return bool True if payment was successful
     */
    public function isPaymentSuccessful(array $parsedNotification): bool
    {
        return isset($parsedNotification['response_code']) &&
               $parsedNotification['response_code'] === '00' &&
               isset($parsedNotification['status']) &&
               $parsedNotification['status'] === 'SUCCESS';
    }

    /**
     * Check if notification indicates failed payment
     *
     * @param array $parsedNotification
     * @return bool True if payment failed
     */
    public function isPaymentFailed(array $parsedNotification): bool
    {
        return isset($parsedNotification['status']) &&
               in_array($parsedNotification['status'], ['PAY_ERROR', 'PAY_CANCEL', '4']);
    }

    /**
     * Check if notification indicates pending payment
     *
     * @param array $parsedNotification
     * @return bool True if payment is pending
     */
    public function isPaymentPending(array $parsedNotification): bool
    {
        return isset($parsedNotification['status']) &&
               in_array($parsedNotification['status'], ['INIT_ORDER', 'NO_PAY', '0', '1', '5']);
    }

    /**
     * Generate success response for webhook
     *
     * @return string Response string to send back to JayaPay
     */
    public function generateSuccessResponse(): string
    {
        return 'SUCCESS';
    }

    /**
     * Generate failure response for webhook
     *
     * @return string Response string to send back to JayaPay
     */
    public function generateFailureResponse(): string
    {
        return 'FAIL';
    }

    /**
     * Get notification status descriptions
     *
     * @return array Status descriptions
     */
    public function getStatusDescriptions(): array
    {
        return [
            // Collection statuses
            'INIT_ORDER' => 'Order initialization',
            'NO_PAY' => 'Not paid',
            'SUCCESS' => 'Payment successful',
            'PAY_CANCEL' => 'Cancelled',
            'PAY_ERROR' => 'Payment failed',

            // Payment statuses
            '0' => 'Pending',
            '1' => 'Processing',
            '2' => 'Payment successful',
            '4' => 'Payment failed',
            '5' => 'Bank payment in progress'
        ];
    }

    /**
     * Handle special status notifications (for digital currencies)
     *
     * @param array $parsedNotification
     * @return bool True if this is a special status notification
     */
    public function isSpecialStatus(array $parsedNotification): bool
    {
        return isset($parsedNotification['special_status']) &&
               $parsedNotification['special_status'] === '1';
    }
}