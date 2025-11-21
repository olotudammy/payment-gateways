<?php

namespace SoftPayment\PaymentGateways\Helpers;

use SoftPayment\PaymentGateways\Dtos\InitiateTransactionRequest;

class PaymentGatewayHelper
{
    /**
     * Create InitiateTransactionRequest from array for backward compatibility
     *
     * @param array $data
     * @return InitiateTransactionRequest
     */
    public static function createInitiateRequest(array $data): InitiateTransactionRequest
    {
        return InitiateTransactionRequest::fromArray($data);
    }
}

