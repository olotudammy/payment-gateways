<?php

namespace SoftPayment\PaymentGateways\Gateways;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use SoftPayment\PaymentGateways\Dtos\InitiateTransactionRequest;
use SoftPayment\PaymentGateways\Dtos\InitiateTransactionResponse;
use SoftPayment\PaymentGateways\Dtos\VerifyTransactionResponse;
use SoftPayment\PaymentGateways\Dtos\WebhookPayload;
use SoftPayment\PaymentGateways\Dtos\WebhookResponse;

class PaypalGateway extends BaseGateway
{
    protected ?string $accessToken = null;
    protected ?int $accessTokenExpiresAt = null;

    public function getName(): string
    {
        return 'paypal';
    }

    protected function getBaseUrl(): string
    {
        $testMode = $this->config['test_mode'] ?? true;

        return $testMode
            ? 'https://api-m.sandbox.paypal.com'
            : 'https://api-m.paypal.com';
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

        $clientId = $this->config['client_id'] ?? '';
        $clientSecret = $this->config['client_secret'] ?? '';

        $response = Http::withBasicAuth($clientId, $clientSecret)
            ->asForm()
            ->post($this->getBaseUrl() . '/v1/oauth2/token', [
                'grant_type' => 'client_credentials',
            ]);

        if (!$response->successful()) {
            throw new RuntimeException('Unable to fetch PayPal access token.');
        }

        $data = $response->json();

        $this->accessToken = $data['access_token'] ?? null;
        $this->accessTokenExpiresAt = time() + ($data['expires_in'] ?? 300);

        if (!$this->accessToken) {
            throw new RuntimeException('PayPal access token missing in response.');
        }

        return $this->accessToken;
    }

    public function initiateTransaction(InitiateTransactionRequest $request): InitiateTransactionResponse
    {
        try {
            $reference = $request->reference ?? $this->generateReference(null, 'PYPL_');
            $callbackUrl = $request->callbackUrl ?? config('payment-gateways.callback_url');
            $currency = strtoupper($request->currency ?? 'USD');

            $payload = [
                'intent' => 'CAPTURE',
                'purchase_units' => [
                    [
                        'reference_id' => $reference,
                        'amount' => [
                            'currency_code' => $currency,
                            'value' => number_format($request->amount, 2, '.', ''),
                        ],
                    ],
                ],
                'application_context' => [
                    'return_url' => $callbackUrl,
                    'cancel_url' => $request->redirectUrl ?? $callbackUrl,
                ],
            ];

            $response = $this->makeRequest('POST', $this->getBaseUrl() . '/v2/checkout/orders', $payload);

            if ($response['success'] && isset($response['data']['id'])) {
                $order = $response['data'];
                $approvalLink = null;

                foreach ($order['links'] ?? [] as $link) {
                    if (($link['rel'] ?? '') === 'approve') {
                        $approvalLink = $link['href'] ?? null;
                        break;
                    }
                }

                if (!$approvalLink) {
                    return InitiateTransactionResponse::failure(
                        message: 'Approval link missing from PayPal response.',
                        gatewayResponse: $order
                    );
                }

                $initiateResponse = InitiateTransactionResponse::success(
                    paymentUrl: $approvalLink,
                    reference: $order['id'],
                    transactionReference: $reference,
                    gatewayResponse: $order
                );

                $this->createTransaction($request, $initiateResponse, $order);

                return $initiateResponse;
            }

            return InitiateTransactionResponse::failure(
                message: $response['data']['message'] ?? 'Failed to initialize PayPal order',
                gatewayResponse: $response['data']
            );
        } catch (\Throwable $exception) {
            $this->logGatewayError('initiateTransaction', $exception);

            return InitiateTransactionResponse::failure(
                message: 'Unable to initialize PayPal transaction at the moment.',
                gatewayResponse: ['error' => $exception->getMessage()]
            );
        }
    }

    public function verifyTransaction(string $reference): VerifyTransactionResponse
    {
        try {
            $response = $this->makeRequest('GET', $this->getBaseUrl() . '/v2/checkout/orders/' . $reference);

            if ($response['success'] && isset($response['data']['status'])) {
                $order = $response['data'];
                $status = $order['status'] === 'COMPLETED' ? 'success' : 'pending';
                $amountInfo = $order['purchase_units'][0]['amount'] ?? [];
                $amount = (float)($amountInfo['value'] ?? 0);
                $currency = $amountInfo['currency_code'] ?? 'USD';

                $this->updateTransaction($reference, $status, $order);

                return VerifyTransactionResponse::success(
                    reference: $reference,
                    status: $status,
                    amount: $amount,
                    currency: $currency,
                    gatewayResponse: $order
                );
            }

            return VerifyTransactionResponse::failure(
                message: $response['data']['message'] ?? 'PayPal order verification failed',
                gatewayResponse: $response['data']
            );
        } catch (\Throwable $exception) {
            $this->logGatewayError('verifyTransaction', $exception);

            return VerifyTransactionResponse::failure(
                message: 'Unable to verify PayPal transaction at the moment.',
                gatewayResponse: ['error' => $exception->getMessage()]
            );
        }
    }

    public function handleWebhook(WebhookPayload $payload): WebhookResponse
    {
        try {
            $event = $payload->event ?? $payload->eventType ?? 'paypal.webhook';
            $data = $payload->data;
            $reference = $data['id'] ?? $payload->getReference();

            if (!$reference) {
                return WebhookResponse::failure('Reference not provided', $event);
            }

            $status = $data['status'] ?? ($data['resource_status'] ?? '');
            $mappedStatus = strtoupper($status) === 'COMPLETED' ? 'success' : 'pending';

            $this->updateTransaction($reference, $mappedStatus, $data);

            return WebhookResponse::success(
                event: $event,
                reference: $reference,
                status: $mappedStatus,
                data: $data
            );
        } catch (\Throwable $exception) {
            $this->logGatewayError('handleWebhook', $exception);

            return WebhookResponse::failure(
                message: 'Unable to process PayPal webhook at the moment.',
                event: $payload->event ?? 'paypal.webhook'
            );
        }
    }
}

