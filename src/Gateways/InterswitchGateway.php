<?php

namespace SoftPayment\PaymentGateways\Gateways;

use SoftPayment\PaymentGateways\Dtos\InitiateTransactionRequest;
use SoftPayment\PaymentGateways\Dtos\InitiateTransactionResponse;
use SoftPayment\PaymentGateways\Dtos\VerifyTransactionResponse;
use SoftPayment\PaymentGateways\Dtos\WebhookPayload;
use SoftPayment\PaymentGateways\Dtos\WebhookResponse;

class InterswitchGateway extends BaseGateway
{
    public function getName(): string
    {
        return 'interswitch';
    }

    protected function getBaseUrl(): string
    {
        $testMode = $this->config['test_mode'] ?? true;

        return $testMode
            ? 'https://sandbox.interswitchng.com'
            : 'https://api.interswitchng.com';
    }

    protected function getDefaultHeaders(): array
    {
        $clientId = $this->config['client_id'] ?? '';
        $clientSecret = $this->config['client_secret'] ?? '';
        $timestamp = (string)round(microtime(true) * 1000);
        $nonce = bin2hex(random_bytes(8));
        $signature = $this->generateSignature($timestamp, $nonce);

        return [
            'Authorization' => 'Basic ' . base64_encode($clientId . ':' . $clientSecret),
            'Content-Type' => 'application/json',
            'Timestamp' => $timestamp,
            'Nonce' => $nonce,
            'Signature' => $signature,
        ];
    }

    protected function generateSignature(string $timestamp, string $nonce): string
    {
        $clientId = $this->config['client_id'] ?? '';
        $macKey = $this->config['mac_key'] ?? '';

        $payload = $clientId . $timestamp . $nonce;

        return base64_encode(hash_hmac('sha256', $payload, $macKey, true));
    }

    public function initiateTransaction(InitiateTransactionRequest $request): InitiateTransactionResponse
    {
        try {
            $reference = $request->reference ?? $this->generateReference(null, 'ISW_');
            $callbackUrl = $request->callbackUrl ?? config('payment-gateways.callback_url');
            $amount = (int)round($request->amount * 100);
            $currency = strtoupper($request->currency ?? 'NGN');

            $payload = [
                'transactionReference' => $reference,
                'amount' => $amount,
                'currencyCode' => $currency,
                'customerId' => $request->email,
                'customerName' => $request->customerName ?? 'Customer',
                'paymentDescription' => $request->description ?? 'Payment',
                'redirectUrl' => $callbackUrl,
                'productId' => $this->config['product_id'] ?? '',
                'metadata' => $request->metadata,
            ];

            $response = $this->makeRequest('POST', $this->getBaseUrl() . '/api/v3/purchases', $payload);

            if ($response['success'] && isset($response['data']['payment_url'])) {
                $purchase = $response['data'];

                $initiateResponse = InitiateTransactionResponse::success(
                    paymentUrl: $purchase['payment_url'],
                    reference: $reference,
                    transactionReference: $purchase['transaction_reference'] ?? $reference,
                    gatewayResponse: $purchase
                );

                $this->createTransaction($request, $initiateResponse, $purchase);

                return $initiateResponse;
            }

            return InitiateTransactionResponse::failure(
                message: $response['data']['message'] ?? 'Failed to initialize Interswitch transaction',
                gatewayResponse: $response['data']
            );
        } catch (\Throwable $exception) {
            $this->logGatewayError('initiateTransaction', $exception);

            return InitiateTransactionResponse::failure(
                message: 'Unable to initialize Interswitch transaction at the moment.',
                gatewayResponse: ['error' => $exception->getMessage()]
            );
        }
    }

    public function verifyTransaction(string $reference): VerifyTransactionResponse
    {
        try {
            $response = $this->makeRequest('GET', $this->getBaseUrl() . '/api/v3/transactions/' . $reference);

            if ($response['success'] && isset($response['data']['status'])) {
                $transaction = $response['data'];
                $status = strtoupper($transaction['status']) === 'SUCCESS' ? 'success' : 'pending';
                $amount = isset($transaction['amount']) ? $transaction['amount'] / 100 : 0;
                $currency = $transaction['currencyCode'] ?? 'NGN';

                $this->updateTransaction($reference, $status, $transaction);

                return VerifyTransactionResponse::success(
                    reference: $reference,
                    status: $status,
                    amount: $amount,
                    currency: $currency,
                    gatewayResponse: $transaction
                );
            }

            return VerifyTransactionResponse::failure(
                message: $response['data']['message'] ?? 'Interswitch verification failed',
                gatewayResponse: $response['data']
            );
        } catch (\Throwable $exception) {
            $this->logGatewayError('verifyTransaction', $exception);

            return VerifyTransactionResponse::failure(
                message: 'Unable to verify Interswitch transaction at the moment.',
                gatewayResponse: ['error' => $exception->getMessage()]
            );
        }
    }

    public function handleWebhook(WebhookPayload $payload): WebhookResponse
    {
        try {
            $event = $payload->event ?? $payload->eventType ?? 'interswitch.webhook';
            $data = $payload->data;
            $reference = $data['transactionReference'] ?? $payload->getReference();

            if (!$reference) {
                return WebhookResponse::failure('Reference not provided', $event);
            }

            $status = strtoupper($data['status'] ?? '') === 'SUCCESS' ? 'success' : 'pending';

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
                message: 'Unable to process Interswitch webhook at the moment.',
                event: $payload->event ?? 'interswitch.webhook'
            );
        }
    }
}

