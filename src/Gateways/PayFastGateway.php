<?php

namespace SoftPayment\PaymentGateways\Gateways;

use SoftPayment\PaymentGateways\Dtos\InitiateTransactionRequest;
use SoftPayment\PaymentGateways\Dtos\InitiateTransactionResponse;
use SoftPayment\PaymentGateways\Dtos\VerifyTransactionResponse;
use SoftPayment\PaymentGateways\Dtos\WebhookPayload;
use SoftPayment\PaymentGateways\Dtos\WebhookResponse;

class PayFastGateway extends BaseGateway
{
    public function getName(): string
    {
        return 'payfast';
    }

    protected function getBaseUrl(): string
    {
        $testMode = $this->config['test_mode'] ?? true;

        return $testMode
            ? 'https://sandbox.payfast.co.za'
            : 'https://www.payfast.co.za';
    }

    protected function getDefaultHeaders(): array
    {
        return [
            'Content-Type' => 'application/json',
        ];
    }

    protected function buildSignature(array $data): string
    {
        ksort($data);

        $queryString = http_build_query($data);
        $passphrase = $this->config['passphrase'] ?? '';

        if ($passphrase !== '') {
            $queryString .= '&passphrase=' . $passphrase;
        }

        return hash('md5', $queryString);
    }

    public function initiateTransaction(InitiateTransactionRequest $request): InitiateTransactionResponse
    {
        try {
            $merchantId = $this->config['merchant_id'] ?? '';
            $merchantKey = $this->config['merchant_key'] ?? '';
            $reference = $request->reference ?? $this->generateReference(null, 'PF_');
            $notifyUrl = $this->config['notify_url'] ?? config('payment-gateways.callback_url');

            $payload = [
                'merchant_id' => $merchantId,
                'merchant_key' => $merchantKey,
                'amount' => number_format($request->amount, 2, '.', ''),
                'item_name' => $request->description ?? 'Payment',
                'email_address' => $request->email,
                'return_url' => $request->callbackUrl ?? config('payment-gateways.callback_url'),
                'cancel_url' => $request->redirectUrl ?? $request->callbackUrl ?? config('payment-gateways.callback_url'),
                'notify_url' => $notifyUrl,
                'm_payment_id' => $reference,
                'custom_str1' => $request->customerName ?? 'Customer',
                'currency' => strtoupper($request->currency ?? 'ZAR'),
                'metadata' => $request->metadata,
            ];

            $payload['signature'] = $this->buildSignature($payload);

            $response = $this->makeRequest('POST', $this->getBaseUrl() . '/eng/process', $payload);

            if ($response['success'] && isset($response['data']['payment_url'])) {
                $gatewayResponse = $response['data'];

                $initiateResponse = InitiateTransactionResponse::success(
                    paymentUrl: $gatewayResponse['payment_url'],
                    reference: $reference,
                    transactionReference: $gatewayResponse['reference'] ?? $reference,
                    gatewayResponse: $gatewayResponse
                );

                $this->createTransaction($request, $initiateResponse, $gatewayResponse);

                return $initiateResponse;
            }

            return InitiateTransactionResponse::failure(
                message: $response['data']['message'] ?? 'Failed to initialize PayFast transaction',
                gatewayResponse: $response['data']
            );
        } catch (\Throwable $exception) {
            $this->logGatewayError('initiateTransaction', $exception);

            return InitiateTransactionResponse::failure(
                message: 'Unable to initialize PayFast transaction at the moment.',
                gatewayResponse: ['error' => $exception->getMessage()]
            );
        }
    }

    public function verifyTransaction(string $reference): VerifyTransactionResponse
    {
        try {
            $response = $this->makeRequest('GET', $this->getBaseUrl() . '/api/transactions/' . $reference);

            if ($response['success'] && isset($response['data']['status'])) {
                $transaction = $response['data'];
                $status = strtolower($transaction['status']) === 'complete' ? 'success' : 'pending';
                $amount = (float)($transaction['amount_gross'] ?? 0);
                $currency = strtoupper($transaction['currency'] ?? 'ZAR');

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
                message: $response['data']['message'] ?? 'PayFast verification failed',
                gatewayResponse: $response['data']
            );
        } catch (\Throwable $exception) {
            $this->logGatewayError('verifyTransaction', $exception);

            return VerifyTransactionResponse::failure(
                message: 'Unable to verify PayFast transaction at the moment.',
                gatewayResponse: ['error' => $exception->getMessage()]
            );
        }
    }

    public function handleWebhook(WebhookPayload $payload): WebhookResponse
    {
        try {
            $event = $payload->event ?? $payload->eventType ?? 'payfast.webhook';
            $data = $payload->data;
            $reference = $data['m_payment_id'] ?? $payload->getReference();

            if (!$reference) {
                return WebhookResponse::failure('Reference not provided', $event);
            }

            $status = strtolower($data['payment_status'] ?? '') === 'complete' ? 'success' : 'pending';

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
                message: 'Unable to process PayFast webhook at the moment.',
                event: $payload->event ?? 'payfast.webhook'
            );
        }
    }
}

