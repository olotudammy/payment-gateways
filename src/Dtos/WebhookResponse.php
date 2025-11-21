<?php

namespace SoftPayment\PaymentGateways\Dtos;

class WebhookResponse
{
    public function __construct(
        public readonly bool $success,
        public readonly ?string $event = null,
        public readonly ?string $reference = null,
        public readonly ?string $status = null,
        public readonly ?string $message = null,
        public readonly array $data = [],
    ) {
    }

    public static function success(
        string $event,
        string $reference,
        string $status,
        array $data = []
    ): self {
        return new self(
            success: true,
            event: $event,
            reference: $reference,
            status: $status,
            data: $data,
        );
    }

    public static function failure(string $message, ?string $event = null): self
    {
        return new self(
            success: false,
            message: $message,
            event: $event,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'success' => $this->success,
            'event' => $this->event,
            'reference' => $this->reference,
            'status' => $this->status,
            'message' => $this->message,
            'data' => $this->data,
        ], fn($value) => $value !== null);
    }
}

