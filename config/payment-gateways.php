<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Gateway
    |--------------------------------------------------------------------------
    |
    | This option controls the default payment gateway that will be used
    | when no specific gateway is requested.
    |
    */

    'default_gateway' => env('PAYMENT_DEFAULT_GATEWAY', 'paystack'),

    /*
    |--------------------------------------------------------------------------
    | Callback URL
    |--------------------------------------------------------------------------
    |
    | The default callback URL for payment redirects after transaction
    | completion. This can be overridden per transaction.
    |
    */

    'callback_url' => env('PAYMENT_CALLBACK_URL', '/payment/callback'),

    /*
    |--------------------------------------------------------------------------
    | Payment Gateways Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for each payment gateway. Set your credentials and
    | other gateway-specific settings here.
    |
    */

    'gateways' => [
        'paystack' => [
            'test_mode' => env('PAYSTACK_TEST_MODE', true),
            'public_key' => env('PAYSTACK_PUBLIC_KEY', ''),
            'secret_key' => env('PAYSTACK_SECRET_KEY', ''),
        ],

        'flutterwave' => [
            'test_mode' => env('FLUTTERWAVE_TEST_MODE', true),
            'public_key' => env('FLUTTERWAVE_PUBLIC_KEY', ''),
            'secret_key' => env('FLUTTERWAVE_SECRET_KEY', ''),
        ],

        'monnify' => [
            'test_mode' => env('MONNIFY_TEST_MODE', true),
            'api_key' => env('MONNIFY_API_KEY', ''),
            'secret_key' => env('MONNIFY_SECRET_KEY', ''),
            'contract_code' => env('MONNIFY_CONTRACT_CODE', ''),
        ],

        'stripe' => [
            'test_mode' => env('STRIPE_TEST_MODE', true),
            'public_key' => env('STRIPE_PUBLIC_KEY', ''),
            'secret_key' => env('STRIPE_SECRET_KEY', ''),
            'webhook_secret' => env('STRIPE_WEBHOOK_SECRET', ''),
        ],

        'paypal' => [
            'test_mode' => env('PAYPAL_TEST_MODE', true),
            'client_id' => env('PAYPAL_CLIENT_ID', ''),
            'client_secret' => env('PAYPAL_CLIENT_SECRET', ''),
        ],

        'pesapal' => [
            'test_mode' => env('PESAPAL_TEST_MODE', true),
            'consumer_key' => env('PESAPAL_CONSUMER_KEY', ''),
            'consumer_secret' => env('PESAPAL_CONSUMER_SECRET', ''),
            'notification_id' => env('PESAPAL_NOTIFICATION_ID', ''),
        ],

        'interswitch' => [
            'test_mode' => env('INTERSWITCH_TEST_MODE', true),
            'client_id' => env('INTERSWITCH_CLIENT_ID', ''),
            'client_secret' => env('INTERSWITCH_CLIENT_SECRET', ''),
            'mac_key' => env('INTERSWITCH_MAC_KEY', ''),
            'product_id' => env('INTERSWITCH_PRODUCT_ID', ''),
        ],

        'payfast' => [
            'test_mode' => env('PAYFAST_TEST_MODE', true),
            'merchant_id' => env('PAYFAST_MERCHANT_ID', ''),
            'merchant_key' => env('PAYFAST_MERCHANT_KEY', ''),
            'passphrase' => env('PAYFAST_PASSPHRASE', ''),
            'notify_url' => env('PAYFAST_NOTIFY_URL', env('PAYMENT_CALLBACK_URL', '/payment/callback')),
        ],
    ],
];

