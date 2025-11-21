<?php

namespace SoftPayment\PaymentGateways\Tests\Unit\Gateways;

use SoftPayment\PaymentGateways\Gateways\PaystackGateway;
use SoftPayment\PaymentGateways\Models\Transaction;
use SoftPayment\PaymentGateways\Models\TransactionLog;
use SoftPayment\PaymentGateways\Tests\TestCase;
use SoftPayment\PaymentGateways\Dtos\InitiateTransactionRequest;
use SoftPayment\PaymentGateways\Dtos\WebhookPayload;
use Illuminate\Support\Facades\Http;

class PaystackGatewayTest extends TestCase
{
    protected PaystackGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gateway = new PaystackGateway(app());
    }

    public function test_can_get_gateway_name(): void
    {
        $this->assertEquals('paystack', $this->gateway->getName());
    }

    public function test_can_initiate_transaction(): void
    {
        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'message' => 'Authorization URL created',
                'data' => [
                    'authorization_url' => 'https://checkout.paystack.com/test',
                    'access_code' => 'test_access_code',
                    'reference' => 'ref_test123',
                ],
            ], 200),
        ]);

        $request = InitiateTransactionRequest::fromArray([
            'amount' => 1000,
            'email' => 'test@example.com',
            'reference' => 'ref_test123',
        ]);

        $result = $this->gateway->initiateTransaction($request);

        $this->assertTrue($result->success);
        $this->assertNotEmpty($result->paymentUrl);
        $this->assertEquals('ref_test123', $result->reference);

        // Verify transaction was created
        $transaction = Transaction::where('reference', 'ref_test123')->first();
        $this->assertNotNull($transaction);
        $this->assertEquals('paystack', $transaction->gateway);
        $this->assertEquals(1000, $transaction->amount);
        $this->assertEquals('pending', $transaction->status);
    }

    public function test_can_verify_transaction(): void
    {
        // Create a transaction first
        Transaction::create([
            'gateway' => 'paystack',
            'reference' => 'ref_test123',
            'amount' => 1000,
            'currency' => 'NGN',
            'status' => 'pending',
            'customer_email' => 'test@example.com',
        ]);

        Http::fake([
            'api.paystack.co/transaction/verify/ref_test123' => Http::response([
                'status' => true,
                'message' => 'Verification successful',
                'data' => [
                    'status' => 'success',
                    'reference' => 'ref_test123',
                    'amount' => 100000, // in kobo
                    'currency' => 'NGN',
                ],
            ], 200),
        ]);

        $result = $this->gateway->verifyTransaction('ref_test123');

        $this->assertTrue($result->success);
        $this->assertEquals('success', $result->status);
        $this->assertEquals(1000, $result->amount); // Should be converted from kobo

        // Verify transaction was updated
        $transaction = Transaction::where('reference', 'ref_test123')->first();
        $this->assertEquals('success', $transaction->status);
    }

    public function test_can_handle_webhook(): void
    {
        Transaction::create([
            'gateway' => 'paystack',
            'reference' => 'ref_test123',
            'amount' => 1000,
            'currency' => 'NGN',
            'status' => 'pending',
        ]);

        $payload = WebhookPayload::fromArray([
            'event' => 'charge.success',
            'data' => [
                'reference' => 'ref_test123',
                'status' => 'success',
                'amount' => 100000,
            ],
        ]);

        $result = $this->gateway->handleWebhook($payload);

        $this->assertTrue($result->success);
        $this->assertEquals('charge.success', $result->event);

        // Verify transaction was updated
        $transaction = Transaction::where('reference', 'ref_test123')->first();
        $this->assertEquals('success', $transaction->status);
    }

    public function test_logs_are_created_for_requests(): void
    {
        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'authorization_url' => 'https://checkout.paystack.com/test',
                    'access_code' => 'test_access_code',
                ],
            ], 200),
        ]);

        $request = InitiateTransactionRequest::fromArray([
            'amount' => 1000,
            'email' => 'test@example.com',
        ]);

        $this->gateway->initiateTransaction($request);

        $log = TransactionLog::where('gateway', 'paystack')->first();
        $this->assertNotNull($log);
        $this->assertEquals('POST', $log->method);
        $this->assertStringContainsString('transaction/initialize', $log->url);
    }
}
