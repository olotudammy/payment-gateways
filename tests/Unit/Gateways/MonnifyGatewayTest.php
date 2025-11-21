<?php

namespace SoftPayment\PaymentGateways\Tests\Unit\Gateways;

use SoftPayment\PaymentGateways\Gateways\MonnifyGateway;
use SoftPayment\PaymentGateways\Models\Transaction;
use SoftPayment\PaymentGateways\Tests\TestCase;
use SoftPayment\PaymentGateways\Dtos\InitiateTransactionRequest;
use SoftPayment\PaymentGateways\Dtos\WebhookPayload;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class MonnifyGatewayTest extends TestCase
{
    protected MonnifyGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gateway = new MonnifyGateway(app());
        Cache::flush();
    }

    public function test_can_get_gateway_name(): void
    {
        $this->assertEquals('monnify', $this->gateway->getName());
    }

    public function test_can_initiate_transaction(): void
    {
        // Mock access token request
        Http::fake([
            'sandbox.monnify.com/api/v1/auth/login' => Http::response([
                'requestSuccessful' => true,
                'responseBody' => [
                    'accessToken' => 'test_token_123',
                ],
            ], 200),
            'sandbox.monnify.com/api/v1/merchant/transactions/init-transaction' => Http::response([
                'requestSuccessful' => true,
                'responseMessage' => 'Success',
                'responseBody' => [
                    'transactionReference' => 'MON_TEST123',
                    'checkoutUrl' => 'https://checkout.monnify.com/test',
                ],
            ], 200),
        ]);

        $request = InitiateTransactionRequest::fromArray([
            'amount' => 1000,
            'email' => 'test@example.com',
            'reference' => 'MON_TEST123',
        ]);

        $result = $this->gateway->initiateTransaction($request);

        $this->assertTrue($result->success);
        $this->assertNotEmpty($result->paymentUrl);
        $this->assertEquals('MON_TEST123', $result->reference);

        $transaction = Transaction::where('reference', 'MON_TEST123')->first();
        $this->assertNotNull($transaction);
        $this->assertEquals('monnify', $transaction->gateway);
    }

    public function test_can_verify_transaction(): void
    {
        Transaction::create([
            'gateway' => 'monnify',
            'reference' => 'MON_TEST123',
            'amount' => 1000,
            'currency' => 'NGN',
            'status' => 'pending',
        ]);

        Http::fake([
            'sandbox.monnify.com/api/v1/auth/login' => Http::response([
                'requestSuccessful' => true,
                'responseBody' => [
                    'accessToken' => 'test_token_123',
                ],
            ], 200),
            'sandbox.monnify.com/api/v1/merchant/transactions/query/MON_TEST123' => Http::response([
                'requestSuccessful' => true,
                'responseMessage' => 'Success',
                'responseBody' => [
                    'paymentStatus' => 'PAID',
                    'amountPaid' => 1000,
                    'currencyCode' => 'NGN',
                ],
            ], 200),
        ]);

        $result = $this->gateway->verifyTransaction('MON_TEST123');

        $this->assertTrue($result->success);
        $this->assertEquals('success', $result->status);

        $transaction = Transaction::where('reference', 'MON_TEST123')->first();
        $this->assertEquals('success', $transaction->status);
    }

    public function test_can_handle_webhook(): void
    {
        Transaction::create([
            'gateway' => 'monnify',
            'reference' => 'MON_TEST123',
            'amount' => 1000,
            'currency' => 'NGN',
            'status' => 'pending',
        ]);

        $payload = WebhookPayload::fromArray([
            'eventType' => 'SUCCESSFUL_TRANSACTION',
            'eventData' => [
                'transactionReference' => 'MON_TEST123',
                'paymentStatus' => 'PAID',
            ],
        ]);

        $result = $this->gateway->handleWebhook($payload);

        $this->assertTrue($result->success);
        $this->assertEquals('SUCCESSFUL_TRANSACTION', $result->event);

        $transaction = Transaction::where('reference', 'MON_TEST123')->first();
        $this->assertEquals('success', $transaction->status);
    }
}
