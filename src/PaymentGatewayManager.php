<?php

namespace SoftPayment\PaymentGateways;

use SoftPayment\PaymentGateways\Contracts\PaymentGatewayInterface;
use SoftPayment\PaymentGateways\Gateways\FlutterwaveGateway;
use SoftPayment\PaymentGateways\Gateways\InterswitchGateway;
use SoftPayment\PaymentGateways\Gateways\MonnifyGateway;
use SoftPayment\PaymentGateways\Gateways\PayFastGateway;
use SoftPayment\PaymentGateways\Gateways\PaypalGateway;
use SoftPayment\PaymentGateways\Gateways\PaystackGateway;
use SoftPayment\PaymentGateways\Gateways\PesapalGateway;
use SoftPayment\PaymentGateways\Gateways\StripeGateway;
use InvalidArgumentException;

class PaymentGatewayManager
{
    protected array $gateways = [];

    public function __construct($app)
    {
        $this->app = $app;
    }

    /**
     * Get a payment gateway instance
     *
     * @param string $name Gateway name (paystack, flutterwave, monnify)
     * @return PaymentGatewayInterface
     * @throws InvalidArgumentException
     */
    public function gateway(string $name): PaymentGatewayInterface
    {
        $name = strtolower($name);

        if (!isset($this->gateways[$name])) {
            $this->gateways[$name] = $this->createGateway($name);
        }

        return $this->gateways[$name];
    }

    /**
     * Create a gateway instance
     *
     * @param string $name
     * @return PaymentGatewayInterface
     * @throws InvalidArgumentException
     */
    protected function createGateway(string $name): PaymentGatewayInterface
    {
        return match ($name) {
            'paystack' => new PaystackGateway($this->app),
            'flutterwave' => new FlutterwaveGateway($this->app),
            'monnify' => new MonnifyGateway($this->app),
            'stripe' => new StripeGateway($this->app),
            'paypal' => new PaypalGateway($this->app),
            'pesapal' => new PesapalGateway($this->app),
            'interswitch' => new InterswitchGateway($this->app),
            'payfast' => new PayFastGateway($this->app),
            default => throw new InvalidArgumentException("Gateway [{$name}] is not supported."),
        };
    }

    /**
     * Get the default gateway
     *
     * @return PaymentGatewayInterface
     */
    public function default(): PaymentGatewayInterface
    {
        $defaultGateway = config('payment-gateways.default_gateway', 'paystack');
        return $this->gateway($defaultGateway);
    }
}

