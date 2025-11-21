<?php

namespace SoftPayment\PaymentGateways\Facades;

use Illuminate\Support\Facades\Facade;
use SoftPayment\PaymentGateways\PaymentGatewayManager;

/**
 * @method static \SoftPayment\PaymentGateways\Contracts\PaymentGatewayInterface gateway(string $name)
 * @method static \SoftPayment\PaymentGateways\Contracts\PaymentGatewayInterface default()
 * 
 * @see \SoftPayment\PaymentGateways\PaymentGatewayManager
 */
class PaymentGateway extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return PaymentGatewayManager::class;
    }
}

