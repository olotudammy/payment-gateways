<?php

namespace SoftPayment\PaymentGateways\Tests\Unit;

use SoftPayment\PaymentGateways\PaymentGatewayManager;
use SoftPayment\PaymentGateways\Tests\TestCase;
use SoftPayment\PaymentGateways\Contracts\PaymentGatewayInterface;
use InvalidArgumentException;

class PaymentGatewayManagerTest extends TestCase
{
    protected PaymentGatewayManager $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = app(PaymentGatewayManager::class);
    }

    public function test_can_get_paystack_gateway(): void
    {
        $gateway = $this->manager->gateway('paystack');

        $this->assertInstanceOf(PaymentGatewayInterface::class, $gateway);
        $this->assertEquals('paystack', $gateway->getName());
    }

    public function test_can_get_flutterwave_gateway(): void
    {
        $gateway = $this->manager->gateway('flutterwave');

        $this->assertInstanceOf(PaymentGatewayInterface::class, $gateway);
        $this->assertEquals('flutterwave', $gateway->getName());
    }

    public function test_can_get_monnify_gateway(): void
    {
        $gateway = $this->manager->gateway('monnify');

        $this->assertInstanceOf(PaymentGatewayInterface::class, $gateway);
        $this->assertEquals('monnify', $gateway->getName());
    }

    public function test_can_get_stripe_gateway(): void
    {
        $gateway = $this->manager->gateway('stripe');

        $this->assertInstanceOf(PaymentGatewayInterface::class, $gateway);
        $this->assertEquals('stripe', $gateway->getName());
    }

    public function test_can_get_paypal_gateway(): void
    {
        $gateway = $this->manager->gateway('paypal');

        $this->assertInstanceOf(PaymentGatewayInterface::class, $gateway);
        $this->assertEquals('paypal', $gateway->getName());
    }

    public function test_can_get_pesapal_gateway(): void
    {
        $gateway = $this->manager->gateway('pesapal');

        $this->assertInstanceOf(PaymentGatewayInterface::class, $gateway);
        $this->assertEquals('pesapal', $gateway->getName());
    }

    public function test_can_get_interswitch_gateway(): void
    {
        $gateway = $this->manager->gateway('interswitch');

        $this->assertInstanceOf(PaymentGatewayInterface::class, $gateway);
        $this->assertEquals('interswitch', $gateway->getName());
    }

    public function test_can_get_payfast_gateway(): void
    {
        $gateway = $this->manager->gateway('payfast');

        $this->assertInstanceOf(PaymentGatewayInterface::class, $gateway);
        $this->assertEquals('payfast', $gateway->getName());
    }

    public function test_throws_exception_for_unsupported_gateway(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Gateway [invalid] is not supported.');

        $this->manager->gateway('invalid');
    }

    public function test_gateway_is_case_insensitive(): void
    {
        $gateway1 = $this->manager->gateway('PAYSTACK');
        $gateway2 = $this->manager->gateway('Paystack');

        $this->assertEquals('paystack', $gateway1->getName());
        $this->assertEquals('paystack', $gateway2->getName());
    }

    public function test_can_get_default_gateway(): void
    {
        $gateway = $this->manager->default();

        $this->assertInstanceOf(PaymentGatewayInterface::class, $gateway);
    }

    public function test_gateway_instances_are_cached(): void
    {
        $gateway1 = $this->manager->gateway('paystack');
        $gateway2 = $this->manager->gateway('paystack');

        $this->assertSame($gateway1, $gateway2);
    }
}

