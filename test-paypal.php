<?php

/**
 * Quick PayPal Sandbox Connection Test
 * Run this from command line: php test-paypal.php
 */

require __DIR__ . '/vendor/autoload.php';

// Load environment
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

use Srmklive\PayPal\Services\PayPal as PayPalClient;

echo "========================================\n";
echo "PayPal Sandbox Connection Test\n";
echo "========================================\n\n";

// Get credentials from .env
$clientId = $_ENV['PAYPAL_SANDBOX_CLIENT_ID'] ?? '';
$clientSecret = $_ENV['PAYPAL_SANDBOX_CLIENT_SECRET'] ?? '';
$mode = $_ENV['PAYPAL_MODE'] ?? 'sandbox';

echo "Mode: $mode\n";
echo "Client ID: " . substr($clientId, 0, 20) . "...\n";
echo "Secret: " . substr($clientSecret, 0, 10) . "...\n\n";

if (empty($clientId) || empty($clientSecret)) {
    echo "❌ ERROR: PayPal credentials not found in .env\n";
    exit(1);
}

try {
    echo "1. Creating PayPal client...\n";
    $provider = new PayPalClient;
    
    echo "2. Setting API credentials...\n";
    $config = [
        'mode'    => $mode,
        'sandbox' => [
            'client_id'     => $clientId,
            'client_secret' => $clientSecret,
            'app_id'        => 'APP-80W284485P519543T',
        ],
        'payment_action' => 'Sale',
        'currency'       => 'USD',
        'notify_url'     => '',
        'locale'         => 'en_US',
        'validate_ssl'   => true,
    ];
    
    $provider->setApiCredentials($config);
    
    echo "3. Getting access token...\n";
    $token = $provider->getAccessToken();
    
    if (isset($token['error'])) {
        echo "❌ FAILED to get access token!\n";
        echo "Error: " . json_encode($token, JSON_PRETTY_PRINT) . "\n";
        exit(1);
    }
    
    echo "✅ Access token received successfully!\n\n";
    
    echo "4. Creating test order...\n";
    $order = $provider->createOrder([
        "intent" => "CAPTURE",
        "purchase_units" => [
            [
                "reference_id" => "test_order_123",
                "amount" => [
                    "currency_code" => "USD",
                    "value" => "10.00"
                ],
                "description" => "Test Order"
            ]
        ],
        "application_context" => [
            "brand_name" => "Eventify Test",
            "locale" => "en-US",
            "landing_page" => "LOGIN",
            "shipping_preference" => "NO_SHIPPING",
            "user_action" => "PAY_NOW",
            "return_url" => "http://localhost:5173/payment/success",
            "cancel_url" => "http://localhost:5173/payment/cancel"
        ]
    ]);
    
    if (isset($order['error'])) {
        echo "❌ FAILED to create order!\n";
        echo "Error: " . json_encode($order, JSON_PRETTY_PRINT) . "\n";
        exit(1);
    }
    
    echo "✅ Order created successfully!\n";
    echo "\nOrder Details:\n";
    echo "  ID: " . ($order['id'] ?? 'N/A') . "\n";
    echo "  Status: " . ($order['status'] ?? 'N/A') . "\n";
    
    if (isset($order['links'])) {
        echo "\n  Approval URL:\n";
        foreach ($order['links'] as $link) {
            if ($link['rel'] === 'approve') {
                echo "  " . $link['href'] . "\n";
            }
        }
    }
    
    echo "\n========================================\n";
    echo "✅ All tests passed! PayPal is working!\n";
    echo "========================================\n";
    
} catch (Exception $e) {
    echo "❌ EXCEPTION occurred!\n";
    echo "Message: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
    exit(1);
}
