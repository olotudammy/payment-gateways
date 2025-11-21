<?php

namespace SoftPayment\PaymentGateways\Gateways;

use SoftPayment\PaymentGateways\Dtos\InitiateTransactionRequest;
use SoftPayment\PaymentGateways\Dtos\InitiateTransactionResponse;
use SoftPayment\PaymentGateways\Dtos\VerifyTransactionResponse;
use SoftPayment\PaymentGateways\Dtos\WebhookPayload;
use SoftPayment\PaymentGateways\Dtos\WebhookResponse;

class PaystackGateway extends BaseGateway
{
    public function getName(): string
    {
        return 'paystack';
    }

    protected function getBaseUrl(): string
    {
        $isTestMode = $this->config['test_mode'] ?? true;
        return 'https://api.paystack.co';
    }

    protected function getDefaultHeaders(): array
    {
        $secretKey = $this->config['secret_key'] ?? '';
        
        return [
            'Authorization' => 'Bearer ' . $secretKey,
            'Content-Type' => 'application/json',
        ];
    }

    public function initiateTransaction(InitiateTransactionRequest $request): InitiateTransactionResponse
    {
        try {
            $reference = $request->reference ?? $this->generateReference(null, 'ref_');
            $callbackUrl = $request->callbackUrl ?? config('payment-gateways.callback_url');

            $payload = [
                'email' => $request->email,
                'amount' => (int)($request->amount * 100), // Convert to kobo
                'reference' => $reference,
                'callback_url' => $callbackUrl,
            ];

            if (!empty($request->metadata)) {
                $payload['metadata'] = $request->metadata;
            }

            if ($request->currency) {
                $payload['currency'] = $request->currency;
            }

            $url = $this->getBaseUrl() . '/transaction/initialize';
            $response = $this->makeRequest('POST', $url, $payload);

            if ($response['success'] && isset($response['data']['status']) && $response['data']['status']) {
                $responseData = $response['data']['data'] ?? [];
                $gatewayResponse = $response['data'];

                $initiateResponse = InitiateTransactionResponse::success(
                    paymentUrl: $responseData['authorization_url'] ?? null,
                    reference: $reference,
                    accessCode: $responseData['access_code'] ?? null,
                    gatewayResponse: $gatewayResponse
                );

                // Create transaction record
                $this->createTransaction($request, $initiateResponse, $gatewayResponse);

                return $initiateResponse;
            }

            return InitiateTransactionResponse::failure(
                message: $response['data']['message'] ?? 'Failed to initialize transaction',
                gatewayResponse: $response['data']
            );
        } catch (\Throwable $exception) {
            $this->logGatewayError('initiateTransaction', $exception);

            return InitiateTransactionResponse::failure(
                message: 'Unable to initialize Paystack transaction at the moment.',
                gatewayResponse: ['error' => $exception->getMessage()]
            );
        }
    }

    public function verifyTransaction(string $reference): VerifyTransactionResponse
    {
        try {
            $url = $this->getBaseUrl() . '/transaction/verify/' . $reference;
            $response = $this->makeRequest('GET', $url);

            if ($response['success'] && isset($response['data']['status']) && $response['data']['status']) {
                $transactionData = $response['data']['data'] ?? [];
                $status = $transactionData['status'] === 'success' ? 'success' : 'failed';
                $amount = ($transactionData['amount'] ?? 0) / 100; // Convert from kobo
                $currency = $transactionData['currency'] ?? 'NGN';

                $this->updateTransaction($reference, $status, $transactionData);

                return VerifyTransactionResponse::success(
                    reference: $reference,
                    status: $status,
                    amount: $amount,
                    currency: $currency,
                    gatewayResponse: $transactionData
                );
            }

            return VerifyTransactionResponse::failure(
                message: $response['data']['message'] ?? 'Transaction verification failed',
                gatewayResponse: $response['data']
            );
        } catch (\Throwable $exception) {
            $this->logGatewayError('verifyTransaction', $exception);

            return VerifyTransactionResponse::failure(
                message: 'Unable to verify Paystack transaction at the moment.',
                gatewayResponse: ['error' => $exception->getMessage()]
            );
        }
    }

    public function handleWebhook(WebhookPayload $payload): WebhookResponse
    {
        try {
            $event = $payload->event ?? '';
            $data = $payload->data;

            if ($event === 'charge.success') {
                $reference = $data['reference'] ?? '';
                $status = $data['status'] === 'success' ? 'success' : 'failed';

                $this->updateTransaction($reference, $status, $data);

                return WebhookResponse::success(
                    event: $event,
                    reference: $reference,
                    status: $status,
                    data: $data
                );
            }

            return WebhookResponse::failure(
                message: 'Unhandled webhook event',
                event: $event
            );
        } catch (\Throwable $exception) {
            $this->logGatewayError('handleWebhook', $exception);

            return WebhookResponse::failure(
                message: 'Unable to process Paystack webhook at the moment.',
                event: $payload->event ?? 'paystack.webhook'
            );
        }
    }
}
