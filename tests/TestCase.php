<?php

namespace SoftPayment\PaymentGateways\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use SoftPayment\PaymentGateways\PaymentGatewaysServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }

    protected function getPackageProviders($app): array
    {
        return [
            PaymentGatewaysServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        $app['config']->set('payment-gateways.gateways.paystack', [
            'test_mode' => true,
            'public_key' => 'pk_test_123',
            'secret_key' => 'sk_test_123',
        ]);

        $app['config']->set('payment-gateways.gateways.flutterwave', [
            'test_mode' => true,
            'public_key' => 'FLWPUBK_TEST_123',
            'secret_key' => 'FLWSECK_TEST_123',
        ]);

        $app['config']->set('payment-gateways.gateways.monnify', [
            'test_mode' => true,
            'api_key' => 'MK_TEST_123',
            'secret_key' => 'MONNIFY_SECRET_123',
            'contract_code' => 'CONTRACT_123',
        ]);

        $app['config']->set('payment-gateways.gateways.stripe', [
            'test_mode' => true,
            'public_key' => 'pk_test_stripe',
            'secret_key' => 'sk_test_stripe',
        ]);

        $app['config']->set('payment-gateways.gateways.paypal', [
            'test_mode' => true,
            'client_id' => 'paypal_client_id',
            'client_secret' => 'paypal_client_secret',
        ]);

        $app['config']->set('payment-gateways.gateways.pesapal', [
            'test_mode' => true,
            'consumer_key' => 'pesapal_consumer_key',
            'consumer_secret' => 'pesapal_consumer_secret',
            'notification_id' => 'pesapal_notification_id',
        ]);

        $app['config']->set('payment-gateways.gateways.interswitch', [
            'test_mode' => true,
            'client_id' => 'interswitch_client_id',
            'client_secret' => 'interswitch_client_secret',
            'mac_key' => 'interswitch_mac_key',
            'product_id' => 'interswitch_product_id',
        ]);

        $app['config']->set('payment-gateways.gateways.payfast', [
            'test_mode' => true,
            'merchant_id' => '10000100',
            'merchant_key' => '46f0cd694581a',
            'passphrase' => 'test_passphrase',
            'notify_url' => 'https://example.com/notify',
        ]);
    }
}

