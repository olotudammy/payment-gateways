<?php

namespace SoftPayment\PaymentGateways\Tests\Unit\Gateways;

use Illuminate\Support\Facades\Http;
use SoftPayment\PaymentGateways\Dtos\InitiateTransactionRequest;
use SoftPayment\PaymentGateways\Dtos\WebhookPayload;
use SoftPayment\PaymentGateways\Gateways\StripeGateway;
use SoftPayment\PaymentGateways\Models\Transaction;
use SoftPayment\PaymentGateways\Tests\TestCase;

class StripeGatewayTest extends TestCase
{
    protected StripeGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gateway = new StripeGateway(app());
    }

    public function test_can_get_gateway_name(): void
    {
        $this->assertEquals('stripe', $this->gateway->getName());
    }

    public function test_can_initiate_transaction(): void
    {
        Http::fake([
            'api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_123',
                'url' => 'https://checkout.stripe.com/pay/cs_test_123',
                'payment_status' => 'unpaid',
            ], 200),
        ]);

        $request = InitiateTransactionRequest::fromArray([
            'amount' => 500,
            'email' => 'stripe@example.com',
            'currency' => 'USD',
        ]);

        $result = $this->gateway->initiateTransaction($request);

        $this->assertTrue($result->success);
        $this->assertEquals('cs_test_123', $result->reference);

        $transaction = Transaction::where('reference', 'cs_test_123')->first();
        $this->assertNotNull($transaction);
        $this->assertEquals('stripe', $transaction->gateway);
    }

    public function test_can_verify_transaction(): void
    {
        Transaction::create([
            'gateway' => 'stripe',
            'reference' => 'cs_test_123',
            'amount' => 500,
            'currency' => 'USD',
            'status' => 'pending',
        ]);

        Http::fake([
            'api.stripe.com/v1/checkout/sessions/cs_test_123' => Http::response([
                'id' => 'cs_test_123',
                'payment_status' => 'paid',
                'amount_total' => 50000,
                'currency' => 'usd',
            ], 200),
        ]);

        $result = $this->gateway->verifyTransaction('cs_test_123');

        $this->assertTrue($result->success);
        $this->assertEquals('success', $result->status);

        $transaction = Transaction::where('reference', 'cs_test_123')->first();
        $this->assertEquals('success', $transaction->status);
    }

    public function test_can_handle_webhook(): void
    {
        Transaction::create([
            'gateway' => 'stripe',
            'reference' => 'cs_test_123',
            'amount' => 500,
            'currency' => 'USD',
            'status' => 'pending',
        ]);

        $payload = WebhookPayload::fromArray([
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_123',
                    'payment_status' => 'paid',
                ],
            ],
        ]);

        $response = $this->gateway->handleWebhook($payload);

        $this->assertTrue($response->success);
        $this->assertEquals('cs_test_123', $response->reference);
        $transaction = Transaction::where('reference', 'cs_test_123')->first();
        $this->assertEquals('success', $transaction->status);
    }
}

