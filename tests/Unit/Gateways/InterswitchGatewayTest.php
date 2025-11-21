<?php

namespace SoftPayment\PaymentGateways\Tests\Unit\Gateways;

use Illuminate\Support\Facades\Http;
use SoftPayment\PaymentGateways\Dtos\InitiateTransactionRequest;
use SoftPayment\PaymentGateways\Dtos\WebhookPayload;
use SoftPayment\PaymentGateways\Gateways\InterswitchGateway;
use SoftPayment\PaymentGateways\Models\Transaction;
use SoftPayment\PaymentGateways\Tests\TestCase;

class InterswitchGatewayTest extends TestCase
{
    protected InterswitchGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gateway = new InterswitchGateway(app());
    }

    public function test_can_initiate_transaction(): void
    {
        Http::fake([
            'sandbox.interswitchng.com/api/v3/purchases' => Http::response([
                'payment_url' => 'https://interswitch.test/pay',
                'transaction_reference' => 'ISW_123456',
            ], 201),
        ]);

        $request = InitiateTransactionRequest::fromArray([
            'amount' => 1000,
            'email' => 'interswitch@example.com',
            'currency' => 'NGN',
        ]);

        $result = $this->gateway->initiateTransaction($request);

        $this->assertTrue($result->success);
        $this->assertEquals('ISW_123456', $result->transactionReference);

        $transaction = Transaction::where('reference', $result->reference)->first();
        $this->assertNotNull($transaction);
        $this->assertEquals('interswitch', $transaction->gateway);
    }

    public function test_can_verify_transaction(): void
    {
        Transaction::create([
            'gateway' => 'interswitch',
            'reference' => 'ISW_REF_123',
            'amount' => 1000,
            'currency' => 'NGN',
            'status' => 'pending',
        ]);

        Http::fake([
            'sandbox.interswitchng.com/api/v3/transactions/ISW_REF_123' => Http::response([
                'status' => 'SUCCESS',
                'amount' => 100000,
                'currencyCode' => 'NGN',
            ], 200),
        ]);

        $result = $this->gateway->verifyTransaction('ISW_REF_123');

        $this->assertTrue($result->success);
        $this->assertEquals('success', $result->status);

        $transaction = Transaction::where('reference', 'ISW_REF_123')->first();
        $this->assertEquals('success', $transaction->status);
    }

    public function test_can_handle_webhook(): void
    {
        Transaction::create([
            'gateway' => 'interswitch',
            'reference' => 'ISW_REF_123',
            'amount' => 1000,
            'currency' => 'NGN',
            'status' => 'pending',
        ]);

        $payload = WebhookPayload::fromArray([
            'eventType' => 'COLLECTION.SUCCESSFUL',
            'data' => [
                'transactionReference' => 'ISW_REF_123',
                'status' => 'SUCCESS',
            ],
        ]);

        $response = $this->gateway->handleWebhook($payload);

        $this->assertTrue($response->success);
        $this->assertEquals('success', $response->status);

        $transaction = Transaction::where('reference', 'ISW_REF_123')->first();
        $this->assertEquals('success', $transaction->status);
    }
}

