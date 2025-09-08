<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Taqin\Jayapay\JayaPay;
use Taqin\Jayapay\Exceptions\ApiException;
use Taqin\Jayapay\Exceptions\ValidationException;
use Taqin\Jayapay\Exceptions\SignatureException;

/**
 * Basic usage example for JayaPay PHP SDK
 *
 * This example demonstrates how to use the SDK for common operations
 */

// Your merchant credentials (replace with actual values)
$merchantCode = 'YOUR_MERCHANT_CODE';
$privateKey = 'YOUR_PRIVATE_KEY'; // PKCS8 format
$platformPublicKey = 'YOUR_PLATFORM_PUBLIC_KEY';

// Initialize SDK
$jayapay = new JayaPay($merchantCode, $privateKey, $platformPublicKey, false); // false for production

try {
    echo "=== JayaPay PHP SDK Basic Usage Example ===\n\n";

    // 1. Create a fiat currency collection order
    echo "1. Creating Fiat Collection Order...\n";
    $fiatOrderParams = [
        'orderNum' => 'TEST' . date('YmdHis'),
        'payMoney' => '10000', // Amount in IDR
        'productDetail' => 'Test Payment',
        'notifyUrl' => 'https://your-domain.com/notify',
        'expiryPeriod' => '1440', // 24 hours
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'phone' => '081234567890',
        'method' => 'BCA' // Optional: specify payment method
    ];

    $fiatOrderResponse = $jayapay->createFiatCollectionOrder($fiatOrderParams);
    echo "Fiat Order Created: " . json_encode($fiatOrderResponse, JSON_PRETTY_PRINT) . "\n\n";

    // 2. Create a digital currency collection order
    echo "2. Creating Digital Collection Order...\n";
    $digitalOrderParams = [
        'mchUserId' => 'user123',
        'orderNum' => 'DIGI' . date('YmdHis'),
        'payMoney' => '0.001000', // Amount in cryptocurrency
        'productDetail' => 'Digital Payment Test',
        'notifyUrl' => 'https://your-domain.com/notify',
        'expiryPeriod' => '720', // 12 hours
        'name' => 'Jane Smith',
        'email' => 'jane@example.com',
        'phone' => '081234567891',
        'method' => 'USDT',
        'currency' => 'USDT',
        'netWork' => 'TRC20',
        'orderVersion' => 'v1.0'
    ];

    $digitalOrderResponse = $jayapay->createDigitalCollectionOrder($digitalOrderParams);
    echo "Digital Order Created: " . json_encode($digitalOrderResponse, JSON_PRETTY_PRINT) . "\n\n";

    // 3. Query order status
    echo "3. Querying Order Status...\n";
    $orderQueryResponse = $jayapay->queryOrder('TEST' . date('YmdHis'));
    echo "Order Status: " . json_encode($orderQueryResponse, JSON_PRETTY_PRINT) . "\n\n";

    // 4. Create a fiat payment
    echo "4. Creating Fiat Payment...\n";
    $fiatPaymentParams = [
        'orderNum' => 'PAY' . date('YmdHis'),
        'money' => '50000', // Amount to pay out
        'feeType' => '0', // 0: deduct from amount, 1: separate fee
        'bankCode' => '014', // BCA
        'number' => '1234567890', // Account number
        'name' => 'Recipient Name',
        'mobile' => '081234567892',
        'email' => 'recipient@example.com',
        'notifyUrl' => 'https://your-domain.com/payment-notify',
        'description' => 'Payment description'
    ];

    $fiatPaymentResponse = $jayapay->createFiatPayment($fiatPaymentParams);
    echo "Fiat Payment Created: " . json_encode($fiatPaymentResponse, JSON_PRETTY_PRINT) . "\n\n";

    // 5. Check account balance
    echo "5. Checking Account Balance...\n";
    $balanceResponse = $jayapay->getBalance('IDR');
    echo "IDR Balance: " . json_encode($balanceResponse, JSON_PRETTY_PRINT) . "\n\n";

    // 6. Verify bank account
    echo "6. Verifying Bank Account...\n";
    $verificationResponse = $jayapay->accountVerification()->verifyByBankCode('014', '1234567890');
    echo "Account Verification: " . json_encode($verificationResponse, JSON_PRETTY_PRINT) . "\n\n";

    echo "=== All operations completed successfully! ===\n";

} catch (ValidationException $e) {
    echo "Validation Error: " . $e->getMessage() . "\n";
    echo "Validation Details: " . json_encode($e->getErrors(), JSON_PRETTY_PRINT) . "\n";
} catch (ApiException $e) {
    echo "API Error: " . $e->getMessage() . "\n";
    echo "Response Code: " . $e->getResponseCode() . "\n";
    if ($e->getResponseMessage()) {
        echo "Response Message: " . $e->getResponseMessage() . "\n";
    }
} catch (SignatureException $e) {
    echo "Signature Error: " . $e->getMessage() . "\n";
} catch (\Exception $e) {
    echo "General Error: " . $e->getMessage() . "\n";
}

/**
 * Webhook handler example
 */
echo "\n=== Webhook Handling Example ===\n";

// Simulate incoming webhook data
$webhookData = [
    'code' => '00',
    'msg' => 'SUCCESS',
    'status' => 'SUCCESS',
    'platOrderNum' => 'BCA123456789',
    'orderNum' => 'TEST123456',
    'method' => 'BCA',
    'payMoney' => '10000',
    'payFee' => '10',
    'name' => 'John Doe',
    'email' => 'john@example.com',
    'platSign' => 'signature_here' // This would be the actual signature
];

try {
    $webhookHandler = $jayapay->webhookHandler();
    $parsedNotification = $webhookHandler->handleNotification($webhookData);

    echo "Webhook processed successfully!\n";
    echo "Payment Status: " . ($webhookHandler->isPaymentSuccessful($parsedNotification) ? 'SUCCESS' : 'FAILED') . "\n";
    echo "Order Number: " . $parsedNotification['merchant_order_number'] . "\n";
    echo "Amount: " . $parsedNotification['payment_amount'] . "\n";

    // Send success response back to JayaPay
    echo "Response to send: " . $webhookHandler->generateSuccessResponse() . "\n";

} catch (SignatureException $e) {
    echo "Webhook signature verification failed: " . $e->getMessage() . "\n";
    echo "Response to send: " . $jayapay->webhookHandler()->generateFailureResponse() . "\n";
}