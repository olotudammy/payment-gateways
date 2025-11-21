<?php

namespace SoftPayment\PaymentGateways\Dtos;

class WebhookPayload
{
    public function __construct(
        public readonly array $data = [],
        public readonly ?string $event = null,
        public readonly ?string $eventType = null,
    ) {
    }

    public static function fromArray(array $payload): self
    {
        // Handle different webhook formats
        // Paystack: { event: 'charge.success', data: {...} }
        // Flutterwave: { event: 'charge.completed', data: {...} }
        // Monnify: { eventType: 'SUCCESSFUL_TRANSACTION', eventData: {...} }
        
        $event = $payload['event'] ?? $payload['type'] ?? $payload['event_type'] ?? null;
        $eventType = $payload['eventType'] ?? $payload['event_type'] ?? $payload['type'] ?? null;

        $data = $payload['data'] ?? $payload['eventData'] ?? $payload['resource'] ?? [];

        if (isset($payload['data']['object']) && is_array($payload['data']['object'])) {
            $data = $payload['data']['object'];
        }

        return new self(
            data: $data,
            event: $event,
            eventType: $eventType,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'event' => $this->event,
            'eventType' => $this->eventType,
            'data' => $this->data,
        ], fn($value) => $value !== null);
    }

    public function getReference(): ?string
    {
        return $this->data['reference'] 
            ?? $this->data['tx_ref'] 
            ?? $this->data['transactionReference']
            ?? $this->data['transaction_reference']
            ?? $this->data['paymentReference'] 
            ?? $this->data['order_tracking_id']
            ?? $this->data['orderTrackingId']
            ?? $this->data['order_id']
            ?? $this->data['orderID']
            ?? $this->data['id']
            ?? null;
    }
}

