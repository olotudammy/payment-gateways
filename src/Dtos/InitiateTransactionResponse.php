<?php

namespace SoftPayment\PaymentGateways\Dtos;

class InitiateTransactionResponse
{
    public function __construct(
        public readonly bool $success,
        public readonly ?string $paymentUrl = null,
        public readonly ?string $reference = null,
        public readonly ?string $accessCode = null,
        public readonly ?string $transactionReference = null,
        public readonly ?string $message = null,
        public readonly array $gatewayResponse = [],
    ) {
    }

    public static function success(
        string $paymentUrl,
        string $reference,
        ?string $accessCode = null,
        ?string $transactionReference = null,
        array $gatewayResponse = []
    ): self {
        return new self(
            success: true,
            paymentUrl: $paymentUrl,
            reference: $reference,
            accessCode: $accessCode,
            transactionReference: $transactionReference,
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
            'payment_url' => $this->paymentUrl,
            'reference' => $this->reference,
            'access_code' => $this->accessCode,
            'transaction_reference' => $this->transactionReference,
            'message' => $this->message,
            'gateway_response' => $this->gatewayResponse,
        ], fn($value) => $value !== null);
    }
}

