<?php

namespace SoftPayment\PaymentGateways\Gateways;

use SoftPayment\PaymentGateways\Dtos\InitiateTransactionRequest;
use SoftPayment\PaymentGateways\Dtos\InitiateTransactionResponse;
use SoftPayment\PaymentGateways\Dtos\VerifyTransactionResponse;
use SoftPayment\PaymentGateways\Dtos\WebhookPayload;
use SoftPayment\PaymentGateways\Dtos\WebhookResponse;

class FlutterwaveGateway extends BaseGateway
{
    public function getName(): string
    {
        return 'flutterwave';
    }

    protected function getBaseUrl(): string
    {
        $isTestMode = $this->config['test_mode'] ?? true;
        return 'https://api.flutterwave.com/v3';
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
            $reference = $request->reference ?? $this->generateReference(null, 'FLW_');
            $redirectUrl = $request->redirectUrl ?? $request->callbackUrl ?? config('payment-gateways.callback_url');

            $payload = [
                'tx_ref' => $reference,
                'amount' => $request->amount,
                'currency' => $request->currency ?? 'NGN',
                'redirect_url' => $redirectUrl,
                'payment_options' => 'card',
                'customer' => [
                    'email' => $request->email,
                    'name' => $request->customerName ?? 'Customer',
                ],
            ];

            if (!empty($request->metadata)) {
                $payload['meta'] = $request->metadata;
            }

            $url = $this->getBaseUrl() . '/payments';
            $response = $this->makeRequest('POST', $url, $payload);

            if ($response['success'] && isset($response['data']['status']) && $response['data']['status'] === 'success') {
                $responseData = $response['data']['data'] ?? [];
                $gatewayResponse = $response['data'];

                $initiateResponse = InitiateTransactionResponse::success(
                    paymentUrl: $responseData['link'] ?? null,
                    reference: $reference,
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
                message: 'Unable to initialize Flutterwave transaction at the moment.',
                gatewayResponse: ['error' => $exception->getMessage()]
            );
        }
    }

    public function verifyTransaction(string $reference): VerifyTransactionResponse
    {
        try {
            $url = $this->getBaseUrl() . '/transactions/' . $reference . '/verify';
            $response = $this->makeRequest('GET', $url);

            if ($response['success'] && isset($response['data']['status']) && $response['data']['status'] === 'success') {
                $transactionData = $response['data']['data'] ?? [];
                $status = $transactionData['status'] === 'successful' ? 'success' : 'failed';
                $amount = $transactionData['amount'] ?? 0;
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
                message: 'Unable to verify Flutterwave transaction at the moment.',
                gatewayResponse: ['error' => $exception->getMessage()]
            );
        }
    }

    public function handleWebhook(WebhookPayload $payload): WebhookResponse
    {
        try {
            $event = $payload->event ?? '';
            $data = $payload->data;

            if ($event === 'charge.completed') {
                $reference = $data['tx_ref'] ?? $data['reference'] ?? '';
                $status = $data['status'] === 'successful' ? 'success' : 'failed';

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
                message: 'Unable to process Flutterwave webhook at the moment.',
                event: $payload->event ?? 'flutterwave.webhook'
            );
        }
    }
}
