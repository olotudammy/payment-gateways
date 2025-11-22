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
    ],
];

