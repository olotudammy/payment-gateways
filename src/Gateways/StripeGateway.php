<?php

namespace SoftPayment\PaymentGateways\Gateways;

use SoftPayment\PaymentGateways\Dtos\InitiateTransactionRequest;
use SoftPayment\PaymentGateways\Dtos\InitiateTransactionResponse;
use SoftPayment\PaymentGateways\Dtos\VerifyTransactionResponse;
use SoftPayment\PaymentGateways\Dtos\WebhookPayload;
use SoftPayment\PaymentGateways\Dtos\WebhookResponse;

class StripeGateway extends BaseGateway
{
    public function getName(): string
    {
        return 'stripe';
    }

    protected function getBaseUrl(): string
    {
        return rtrim($this->config['base_url'] ?? 'https://api.stripe.com/v1', '/');
    }

    protected function getDefaultHeaders(): array
    {
        return [
            'Authorization' => 'Bearer ' . ($this->config['secret_key'] ?? ''),
            'Content-Type' => 'application/json',
        ];
    }

    public function initiateTransaction(InitiateTransactionRequest $request): InitiateTransactionResponse
    {
        try {
            $reference = $request->reference ?? $this->generateReference(null, 'STR_');
            $callbackUrl = $request->callbackUrl ?? config('payment-gateways.callback_url');
            $cancelUrl = $request->redirectUrl ?? $callbackUrl;

            $payload = [
                'mode' => 'payment',
                'success_url' => $callbackUrl . '?reference=' . urlencode($reference),
                'cancel_url' => $cancelUrl,
                'customer_email' => $request->email,
                'client_reference_id' => $reference,
                'line_items' => [
                    [
                        'price_data' => [
                            'currency' => strtolower($request->currency ?? 'usd'),
                            'product_data' => [
                                'name' => $request->description ?? 'Payment',
                            ],
                            'unit_amount' => (int)round($request->amount * 100),
                        ],
                        'quantity' => 1,
                    ],
                ],
                'metadata' => $request->metadata,
            ];

            $response = $this->makeRequest('POST', $this->getBaseUrl() . '/checkout/sessions', $payload);

            if ($response['success'] && isset($response['data']['id'], $response['data']['url'])) {
                $session = $response['data'];

                $initiateResponse = InitiateTransactionResponse::success(
                    paymentUrl: $session['url'],
                    reference: $session['id'],
                    transactionReference: $reference,
                    gatewayResponse: $session
                );

                $this->createTransaction($request, $initiateResponse, $session);

                return $initiateResponse;
            }

            return InitiateTransactionResponse::failure(
                message: $response['data']['error']['message'] ?? 'Failed to initialize transaction',
                gatewayResponse: $response['data']
            );
        } catch (\Throwable $exception) {
            $this->logGatewayError('initiateTransaction', $exception);

            return InitiateTransactionResponse::failure(
                message: 'Unable to initialize Stripe transaction at the moment.',
                gatewayResponse: ['error' => $exception->getMessage()]
            );
        }
    }

    public function verifyTransaction(string $reference): VerifyTransactionResponse
    {
        try {
            $response = $this->makeRequest('GET', $this->getBaseUrl() . '/checkout/sessions/' . $reference);

            if ($response['success'] && isset($response['data']['payment_status'])) {
                $session = $response['data'];
                $status = $session['payment_status'] === 'paid' ? 'success' : 'pending';
                $amount = isset($session['amount_total']) ? $session['amount_total'] / 100 : 0;
                $currency = isset($session['currency']) ? strtoupper($session['currency']) : 'USD';

                $this->updateTransaction($reference, $status, $session);

                return VerifyTransactionResponse::success(
                    reference: $reference,
                    status: $status,
                    amount: $amount,
                    currency: $currency,
                    gatewayResponse: $session
                );
            }

            return VerifyTransactionResponse::failure(
                message: $response['data']['error']['message'] ?? 'Transaction verification failed',
                gatewayResponse: $response['data']
            );
        } catch (\Throwable $exception) {
            $this->logGatewayError('verifyTransaction', $exception);

            return VerifyTransactionResponse::failure(
                message: 'Unable to verify Stripe transaction at the moment.',
                gatewayResponse: ['error' => $exception->getMessage()]
            );
        }
    }

    public function handleWebhook(WebhookPayload $payload): WebhookResponse
    {
        try {
            $event = $payload->event ?? $payload->eventType ?? 'stripe.webhook';
            $data = $payload->data;
            $reference = $data['id'] ?? $payload->getReference();

            if (!$reference) {
                return WebhookResponse::failure('Reference not provided', $event);
            }

            $statusValue = $data['payment_status'] ?? $data['status'] ?? '';
            $status = $statusValue === 'paid' || $statusValue === 'succeeded' ? 'success' : 'pending';

            $this->updateTransaction($reference, $status, $data);

            return WebhookResponse::success(
                event: $event,
                reference: $reference,
                status: $status,
                data: $data
            );
        } catch (\Throwable $exception) {
            $this->logGatewayError('handleWebhook', $exception);

            return WebhookResponse::failure(
                message: 'Unable to process Stripe webhook at the moment.',
                event: $payload->event ?? 'stripe.webhook'
            );
        }
    }
}

