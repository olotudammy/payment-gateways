<?php

namespace SoftPayment\PaymentGateways\Gateways;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use SoftPayment\PaymentGateways\Dtos\InitiateTransactionRequest;
use SoftPayment\PaymentGateways\Dtos\InitiateTransactionResponse;
use SoftPayment\PaymentGateways\Dtos\VerifyTransactionResponse;
use SoftPayment\PaymentGateways\Dtos\WebhookPayload;
use SoftPayment\PaymentGateways\Dtos\WebhookResponse;

class PesapalGateway extends BaseGateway
{
    protected ?string $accessToken = null;
    protected ?int $accessTokenExpiresAt = null;

    public function getName(): string
    {
        return 'pesapal';
    }

    protected function getBaseUrl(): string
    {
        $testMode = $this->config['test_mode'] ?? true;

        return $testMode
            ? 'https://cybqa.pesapal.com/pesapalv3'
            : 'https://pay.pesapal.com/v3';
    }

    protected function getDefaultHeaders(): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->getAccessToken(),
            'Content-Type' => 'application/json',
        ];
    }

    protected function getAccessToken(): string
    {
        if ($this->accessToken && $this->accessTokenExpiresAt && $this->accessTokenExpiresAt > time()) {
            return $this->accessToken;
        }

        $payload = [
            'consumer_key' => $this->config['consumer_key'] ?? '',
            'consumer_secret' => $this->config['consumer_secret'] ?? '',
        ];

        $response = Http::withHeaders(['Content-Type' => 'application/json'])
            ->post($this->getBaseUrl() . '/api/Auth/RequestToken', $payload);

        if (!$response->successful()) {
            throw new RuntimeException('Unable to fetch Pesapal access token.');
        }

        $data = $response->json();

        $this->accessToken = $data['token'] ?? $data['access_token'] ?? null;
        $this->accessTokenExpiresAt = time() + ($data['expires_in'] ?? 1800);

        if (!$this->accessToken) {
            throw new RuntimeException('Pesapal token missing in response.');
        }

        return $this->accessToken;
    }

    public function initiateTransaction(InitiateTransactionRequest $request): InitiateTransactionResponse
    {
        try {
            $reference = $request->reference ?? $this->generateReference(null, 'PSP_');
            $callbackUrl = $request->callbackUrl ?? config('payment-gateways.callback_url');
            $currency = strtoupper($request->currency ?? 'KES');

            $payload = array_filter([
                'id' => $reference,
                'currency' => $currency,
                'amount' => number_format($request->amount, 2, '.', ''),
                'description' => $request->description ?? 'Payment',
                'callback_url' => $callbackUrl,
                'redirect_mode' => 'GET',
                'notification_id' => $this->config['notification_id'] ?? null,
                'branch' => $request->metadata['branch'] ?? null,
                'billing_address' => [
                    'email_address' => $request->email,
                    'first_name' => $request->customerName ?? 'Customer',
                ],
                'metadata' => $request->metadata,
            ], fn($value) => $value !== null);

            $response = $this->makeRequest('POST', $this->getBaseUrl() . '/api/Transactions/SubmitOrderRequest', $payload);

            if ($response['success'] && isset($response['data']['redirect_url'])) {
                $order = $response['data'];
                $trackingId = $order['order_tracking_id'] ?? $order['tracking_id'] ?? $reference;

                $initiateResponse = InitiateTransactionResponse::success(
                    paymentUrl: $order['redirect_url'],
                    reference: $trackingId,
                    transactionReference: $reference,
                    gatewayResponse: $order
                );

                $this->createTransaction($request, $initiateResponse, $order);

                return $initiateResponse;
            }

            return InitiateTransactionResponse::failure(
                message: $response['data']['message'] ?? 'Failed to initialize Pesapal transaction',
                gatewayResponse: $response['data']
            );
        } catch (\Throwable $exception) {
            $this->logGatewayError('initiateTransaction', $exception);

            return InitiateTransactionResponse::failure(
                message: 'Unable to initialize Pesapal transaction at the moment.',
                gatewayResponse: ['error' => $exception->getMessage()]
            );
        }
    }

    public function verifyTransaction(string $reference): VerifyTransactionResponse
    {
        try {
            $response = $this->makeRequest('GET', $this->getBaseUrl() . '/api/Transactions/GetTransactionStatus/' . $reference);

            if ($response['success'] && isset($response['data']['status_code'])) {
                $statusCode = (int)$response['data']['status_code'];
                $status = $statusCode === 1 ? 'success' : 'pending';
                $amount = (float)($response['data']['amount'] ?? 0);
                $currency = $response['data']['currency'] ?? 'KES';

                $this->updateTransaction($reference, $status, $response['data']);

                return VerifyTransactionResponse::success(
                    reference: $reference,
                    status: $status,
                    amount: $amount,
                    currency: $currency,
                    gatewayResponse: $response['data']
                );
            }

            return VerifyTransactionResponse::failure(
                message: $response['data']['message'] ?? 'Pesapal verification failed',
                gatewayResponse: $response['data']
            );
        } catch (\Throwable $exception) {
            $this->logGatewayError('verifyTransaction', $exception);

            return VerifyTransactionResponse::failure(
                message: 'Unable to verify Pesapal transaction at the moment.',
                gatewayResponse: ['error' => $exception->getMessage()]
            );
        }
    }

    public function handleWebhook(WebhookPayload $payload): WebhookResponse
    {
        try {
            $event = $payload->event ?? $payload->eventType ?? 'pesapal.webhook';
            $data = $payload->data;
            $reference = $data['order_tracking_id'] ?? $payload->getReference();

            if (!$reference) {
                return WebhookResponse::failure('Reference not provided', $event);
            }

            $statusCode = (int)($data['status_code'] ?? 0);
            $status = $statusCode === 1 ? 'success' : 'pending';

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
                message: 'Unable to process Pesapal webhook at the moment.',
                event: $payload->event ?? 'pesapal.webhook'
            );
        }
    }
}

