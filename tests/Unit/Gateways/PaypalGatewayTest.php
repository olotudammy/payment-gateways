<?php

namespace SoftPayment\PaymentGateways\Tests\Unit\Gateways;

use Illuminate\Support\Facades\Http;
use SoftPayment\PaymentGateways\Dtos\InitiateTransactionRequest;
use SoftPayment\PaymentGateways\Dtos\WebhookPayload;
use SoftPayment\PaymentGateways\Gateways\PaypalGateway;
use SoftPayment\PaymentGateways\Models\Transaction;
use SoftPayment\PaymentGateways\Tests\TestCase;

class PaypalGatewayTest extends TestCase
{
    protected PaypalGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gateway = new PaypalGateway(app());
    }

    protected function fakeToken(): void
    {
        Http::fake([
            'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
                'access_token' => 'test_access_token',
                'expires_in' => 3600,
            ], 200),
        ]);
    }

    public function test_can_get_gateway_name(): void
    {
        $this->assertEquals('paypal', $this->gateway->getName());
    }

    public function test_can_initiate_transaction(): void
    {
        Http::fake([
            'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
                'access_token' => 'test_access_token',
                'expires_in' => 3600,
            ], 200),
            'api-m.sandbox.paypal.com/v2/checkout/orders' => Http::response([
                'id' => 'PAYPAL_ORDER_123',
                'links' => [
                    ['rel' => 'approve', 'href' => 'https://paypal.test/checkout'],
                ],
            ], 201),
        ]);

        $request = InitiateTransactionRequest::fromArray([
            'amount' => 100,
            'email' => 'paypal@example.com',
            'currency' => 'USD',
        ]);

        $result = $this->gateway->initiateTransaction($request);

        $this->assertTrue($result->success);
        $this->assertEquals('PAYPAL_ORDER_123', $result->reference);

        $transaction = Transaction::where('reference', 'PAYPAL_ORDER_123')->first();
        $this->assertNotNull($transaction);
        $this->assertEquals('paypal', $transaction->gateway);
    }

    public function test_can_verify_transaction(): void
    {
        Transaction::create([
            'gateway' => 'paypal',
            'reference' => 'PAYPAL_ORDER_123',
            'amount' => 100,
            'currency' => 'USD',
            'status' => 'pending',
        ]);

        Http::fake([
            'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
                'access_token' => 'test_access_token',
                'expires_in' => 3600,
            ], 200),
            'api-m.sandbox.paypal.com/v2/checkout/orders/PAYPAL_ORDER_123' => Http::response([
                'id' => 'PAYPAL_ORDER_123',
                'status' => 'COMPLETED',
                'purchase_units' => [
                    [
                        'amount' => [
                            'value' => '100.00',
                            'currency_code' => 'USD',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $result = $this->gateway->verifyTransaction('PAYPAL_ORDER_123');

        $this->assertTrue($result->success);
        $this->assertEquals('success', $result->status);

        $transaction = Transaction::where('reference', 'PAYPAL_ORDER_123')->first();
        $this->assertEquals('success', $transaction->status);
    }

    public function test_can_handle_webhook(): void
    {
        Transaction::create([
            'gateway' => 'paypal',
            'reference' => 'PAYPAL_ORDER_123',
            'amount' => 100,
            'currency' => 'USD',
            'status' => 'pending',
        ]);

        $payload = WebhookPayload::fromArray([
            'event_type' => 'CHECKOUT.ORDER.APPROVED',
            'resource' => [
                'id' => 'PAYPAL_ORDER_123',
                'status' => 'COMPLETED',
            ],
        ]);

        $response = $this->gateway->handleWebhook($payload);

        $this->assertTrue($response->success);
        $this->assertEquals('success', $response->status);

        $transaction = Transaction::where('reference', 'PAYPAL_ORDER_123')->first();
        $this->assertEquals('success', $transaction->status);
    }
}

