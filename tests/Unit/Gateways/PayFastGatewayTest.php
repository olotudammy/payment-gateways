<?php

namespace SoftPayment\PaymentGateways\Tests\Unit\Gateways;

use Illuminate\Support\Facades\Http;
use SoftPayment\PaymentGateways\Dtos\InitiateTransactionRequest;
use SoftPayment\PaymentGateways\Dtos\WebhookPayload;
use SoftPayment\PaymentGateways\Gateways\PayFastGateway;
use SoftPayment\PaymentGateways\Models\Transaction;
use SoftPayment\PaymentGateways\Tests\TestCase;

class PayFastGatewayTest extends TestCase
{
    protected PayFastGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gateway = new PayFastGateway(app());
    }

    public function test_can_initiate_transaction(): void
    {
        Http::fake([
            'sandbox.payfast.co.za/eng/process' => Http::response([
                'payment_url' => 'https://sandbox.payfast.co.za/eng/process?token=abc',
                'reference' => 'PF_TEST_REF',
            ], 200),
        ]);

        $request = InitiateTransactionRequest::fromArray([
            'amount' => 150,
            'email' => 'payfast@example.com',
            'currency' => 'ZAR',
            'description' => 'Test order',
        ]);

        $response = $this->gateway->initiateTransaction($request);

        $this->assertTrue($response->success);
        $this->assertNotEmpty($response->paymentUrl);

        $transaction = Transaction::where('reference', $response->reference)->first();
        $this->assertNotNull($transaction);
        $this->assertEquals('payfast', $transaction->gateway);
    }

    public function test_can_verify_transaction(): void
    {
        Transaction::create([
            'gateway' => 'payfast',
            'reference' => 'PF_REF_123',
            'amount' => 150,
            'currency' => 'ZAR',
            'status' => 'pending',
        ]);

        Http::fake([
            'sandbox.payfast.co.za/api/transactions/PF_REF_123' => Http::response([
                'status' => 'COMPLETE',
                'amount_gross' => '150.00',
                'currency' => 'ZAR',
            ], 200),
        ]);

        $result = $this->gateway->verifyTransaction('PF_REF_123');

        $this->assertTrue($result->success);
        $this->assertEquals('success', $result->status);

        $transaction = Transaction::where('reference', 'PF_REF_123')->first();
        $this->assertEquals('success', $transaction->status);
    }

    public function test_can_handle_webhook(): void
    {
        Transaction::create([
            'gateway' => 'payfast',
            'reference' => 'PF_REF_123',
            'amount' => 150,
            'currency' => 'ZAR',
            'status' => 'pending',
        ]);

        $payload = WebhookPayload::fromArray([
            'event' => 'PAYMENT.COMPLETE',
            'data' => [
                'm_payment_id' => 'PF_REF_123',
                'payment_status' => 'COMPLETE',
            ],
        ]);

        $response = $this->gateway->handleWebhook($payload);

        $this->assertTrue($response->success);
        $this->assertEquals('success', $response->status);

        $transaction = Transaction::where('reference', 'PF_REF_123')->first();
        $this->assertEquals('success', $transaction->status);
    }
}

