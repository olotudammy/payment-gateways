<?php

namespace SoftPayment\PaymentGateways\Gateways;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use SoftPayment\PaymentGateways\Dtos\InitiateTransactionRequest;
use SoftPayment\PaymentGateways\Dtos\InitiateTransactionResponse;
use SoftPayment\PaymentGateways\Dtos\VerifyTransactionResponse;
use SoftPayment\PaymentGateways\Dtos\WebhookPayload;
use SoftPayment\PaymentGateways\Dtos\WebhookResponse;

class MonnifyGateway extends BaseGateway
{
    protected ?string $accessToken = null;

    public function getName(): string
    {
        return 'monnify';
    }

    protected function getBaseUrl(): string
    {
        $isTestMode = $this->config['test_mode'] ?? true;
        return $isTestMode
            ? 'https://sandbox.monnify.com/api/v1'
            : 'https://api.monnify.com/api/v1';
    }

    protected function getDefaultHeaders(): array
    {
        $apiKey = $this->config['api_key'] ?? '';
        $secretKey = $this->config['secret_key'] ?? '';
        
        // Get or generate access token
        $token = $this->getAccessToken($apiKey, $secretKey);

        return [
            'Authorization' => 'Bearer ' . $token,
            'Content-Type' => 'application/json',
        ];
    }

    /**
     * Get access token for Monnify (required for authenticated requests)
     *
     * @param string $apiKey
     * @param string $secretKey
     * @return string
     */
    protected function getAccessToken(string $apiKey, string $secretKey): string
    {
        $cacheKey = "monnify_access_token_{$apiKey}";

        return Cache::remember($cacheKey, 3600, function () use ($apiKey, $secretKey) {
            $credentials = base64_encode($apiKey . ':' . $secretKey);
            
            $response = Http::withHeaders([
                'Authorization' => 'Basic ' . $credentials,
                'Content-Type' => 'application/json',
            ])->post($this->getBaseUrl() . '/auth/login');

            if ($response->successful() && $response->json('requestSuccessful')) {
                return $response->json('responseBody.accessToken');
            }

            throw new \Exception('Failed to obtain Monnify access token');
        });
    }

    public function initiateTransaction(InitiateTransactionRequest $request): InitiateTransactionResponse
    {
        try {
            $reference = $request->reference ?? $this->generateReference(null, 'MON_');
            $callbackUrl = $request->callbackUrl ?? config('payment-gateways.callback_url');
            $contractCode = $this->config['contract_code'] ?? '';

            $payload = [
                'amount' => $request->amount,
                'customerName' => $request->customerName ?? 'Customer',
                'customerEmail' => $request->email,
                'paymentReference' => $reference,
                'paymentDescription' => $request->description ?? 'Payment',
                'currencyCode' => $request->currency ?? 'NGN',
                'contractCode' => $contractCode,
                'redirectUrl' => $callbackUrl,
            ];

            if (!empty($request->metadata)) {
                $payload['metadata'] = $request->metadata;
            }

            $url = $this->getBaseUrl() . '/merchant/transactions/init-transaction';
            $response = $this->makeRequest('POST', $url, $payload);

            if ($response['success'] && isset($response['data']['requestSuccessful']) && $response['data']['requestSuccessful']) {
                $responseBody = $response['data']['responseBody'] ?? [];
                $gatewayResponse = $response['data'];

                $initiateResponse = InitiateTransactionResponse::success(
                    paymentUrl: $responseBody['checkoutUrl'] ?? null,
                    reference: $reference,
                    transactionReference: $responseBody['transactionReference'] ?? null,
                    gatewayResponse: $gatewayResponse
                );

                // Create transaction record
                $this->createTransaction($request, $initiateResponse, $gatewayResponse);

                return $initiateResponse;
            }

            return InitiateTransactionResponse::failure(
                message: $response['data']['responseMessage'] ?? 'Failed to initialize transaction',
                gatewayResponse: $response['data']
            );
        } catch (\Throwable $exception) {
            $this->logGatewayError('initiateTransaction', $exception);

            return InitiateTransactionResponse::failure(
                message: 'Unable to initialize Monnify transaction at the moment.',
                gatewayResponse: ['error' => $exception->getMessage()]
            );
        }
    }

    public function verifyTransaction(string $reference): VerifyTransactionResponse
    {
        try {
            $url = $this->getBaseUrl() . '/merchant/transactions/query/' . $reference;
            $response = $this->makeRequest('GET', $url);

            if ($response['success'] && isset($response['data']['requestSuccessful']) && $response['data']['requestSuccessful']) {
                $transactionData = $response['data']['responseBody'] ?? [];
                $status = $transactionData['paymentStatus'] === 'PAID' ? 'success' : 'failed';
                $amount = $transactionData['amountPaid'] ?? 0;
                $currency = $transactionData['currencyCode'] ?? 'NGN';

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
                message: $response['data']['responseMessage'] ?? 'Transaction verification failed',
                gatewayResponse: $response['data']
            );
        } catch (\Throwable $exception) {
            $this->logGatewayError('verifyTransaction', $exception);

            return VerifyTransactionResponse::failure(
                message: 'Unable to verify Monnify transaction at the moment.',
                gatewayResponse: ['error' => $exception->getMessage()]
            );
        }
    }

    public function handleWebhook(WebhookPayload $payload): WebhookResponse
    {
        try {
            $eventType = $payload->eventType ?? '';
            $eventData = $payload->data;

            if ($eventType === 'SUCCESSFUL_TRANSACTION') {
                $reference = $eventData['transactionReference'] ?? $eventData['paymentReference'] ?? '';
                $status = $eventData['paymentStatus'] === 'PAID' ? 'success' : 'failed';

                $this->updateTransaction($reference, $status, $eventData);

                return WebhookResponse::success(
                    event: $eventType,
                    reference: $reference,
                    status: $status,
                    data: $eventData
                );
            }

            return WebhookResponse::failure(
                message: 'Unhandled webhook event',
                event: $eventType
            );
        } catch (\Throwable $exception) {
            $this->logGatewayError('handleWebhook', $exception);

            return WebhookResponse::failure(
                message: 'Unable to process Monnify webhook at the moment.',
                event: $payload->eventType ?? 'monnify.webhook'
            );
        }
    }
}
