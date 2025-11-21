<?php

namespace SoftPayment\PaymentGateways\Dtos;

class InitiateTransactionRequest
{
    public function __construct(
        public readonly float $amount,
        public readonly string $email,
        public readonly ?string $reference = null,
        public readonly ?string $callbackUrl = null,
        public readonly ?string $redirectUrl = null,
        public readonly ?string $currency = 'NGN',
        public readonly ?string $customerName = null,
        public readonly ?string $description = null,
        public readonly array $metadata = [],
        public readonly ?int $userId = null,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            amount: (float)($data['amount'] ?? 0),
            email: $data['email'] ?? $data['customer_email'] ?? '',
            reference: $data['reference'] ?? null,
            callbackUrl: $data['callback_url'] ?? null,
            redirectUrl: $data['redirect_url'] ?? null,
            currency: $data['currency'] ?? 'NGN',
            customerName: $data['name'] ?? $data['customer_name'] ?? null,
            description: $data['description'] ?? null,
            metadata: $data['metadata'] ?? [],
            userId: isset($data['user_id']) ? (int)$data['user_id'] : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'amount' => $this->amount,
            'email' => $this->email,
            'reference' => $this->reference,
            'callback_url' => $this->callbackUrl,
            'redirect_url' => $this->redirectUrl,
            'currency' => $this->currency,
            'customer_name' => $this->customerName,
            'name' => $this->customerName,
            'customer_email' => $this->email,
            'description' => $this->description,
            'metadata' => $this->metadata,
            'user_id' => $this->userId,
        ], fn($value) => $value !== null);
    }
}

