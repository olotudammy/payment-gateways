<?php

namespace SoftPayment\PaymentGateways\Dtos;

class VerifyTransactionResponse
{
    public function __construct(
        public readonly bool $success,
        public readonly ?string $reference = null,
        public readonly ?string $status = null,
        public readonly ?float $amount = null,
        public readonly ?string $currency = null,
        public readonly ?string $message = null,
        public readonly array $gatewayResponse = [],
    ) {
    }

    public static function success(
        string $reference,
        string $status,
        float $amount,
        string $currency = 'NGN',
        array $gatewayResponse = []
    ): self {
        return new self(
            success: true,
            reference: $reference,
            status: $status,
            amount: $amount,
            currency: $currency,
            gatewayResponse: $gatewayResponse,
        );
    }

    public static function failure(string $message, array $gatewayResponse = []): self
    {
        return new self(
            success: false,
            message: $message,
            gatewayResponse: $gatewayResponse,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'success' => $this->success,
            'reference' => $this->reference,
            'status' => $this->status,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'message' => $this->message,
            'gateway_response' => $this->gatewayResponse,
        ], fn($value) => $value !== null);
    }
}

