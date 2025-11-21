<?php

namespace SoftPayment\PaymentGateways\Tests\Unit\Gateways;

use SoftPayment\PaymentGateways\Gateways\FlutterwaveGateway;
use SoftPayment\PaymentGateways\Models\Transaction;
use SoftPayment\PaymentGateways\Tests\TestCase;
use SoftPayment\PaymentGateways\Dtos\InitiateTransactionRequest;
use SoftPayment\PaymentGateways\Dtos\WebhookPayload;
use Illuminate\Support\Facades\Http;

class FlutterwaveGatewayTest extends TestCase
{
    protected FlutterwaveGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gateway = new FlutterwaveGateway(app());
    }

    public function test_can_get_gateway_name(): void
    {
        $this->assertEquals('flutterwave', $this->gateway->getName());
    }

    public function test_can_initiate_transaction(): void
    {
        Http::fake([
            'api.flutterwave.com/v3/payments' => Http::response([
                'status' => 'success',
                'message' => 'Hosted Link',
                'data' => [
                    'link' => 'https://checkout.flutterwave.com/test',
                    'tx_ref' => 'FLW_TEST123',
                ],
            ], 200),
        ]);

        $request = InitiateTransactionRequest::fromArray([
            'amount' => 1000,
            'email' => 'test@example.com',
            'reference' => 'FLW_TEST123',
        ]);

        $result = $this->gateway->initiateTransaction($request);

        $this->assertTrue($result->success);
        $this->assertNotEmpty($result->paymentUrl);
        $this->assertEquals('FLW_TEST123', $result->reference);

        $transaction = Transaction::where('reference', 'FLW_TEST123')->first();
        $this->assertNotNull($transaction);
        $this->assertEquals('flutterwave', $transaction->gateway);
    }

    public function test_can_verify_transaction(): void
    {
        Transaction::create([
            'gateway' => 'flutterwave',
            'reference' => 'FLW_TEST123',
            'amount' => 1000,
            'currency' => 'NGN',
            'status' => 'pending',
        ]);

        Http::fake([
            'api.flutterwave.com/v3/transactions/FLW_TEST123/verify' => Http::response([
                'status' => 'success',
                'message' => 'Transaction fetched successfully',
                'data' => [
                    'status' => 'successful',
                    'tx_ref' => 'FLW_TEST123',
                    'amount' => 1000,
                    'currency' => 'NGN',
                ],
            ], 200),
        ]);

        $result = $this->gateway->verifyTransaction('FLW_TEST123');

        $this->assertTrue($result->success);
        $this->assertEquals('success', $result->status);

        $transaction = Transaction::where('reference', 'FLW_TEST123')->first();
        $this->assertEquals('success', $transaction->status);
    }

    public function test_can_handle_webhook(): void
    {
        Transaction::create([
            'gateway' => 'flutterwave',
            'reference' => 'FLW_TEST123',
            'amount' => 1000,
            'currency' => 'NGN',
            'status' => 'pending',
        ]);

        $payload = WebhookPayload::fromArray([
            'event' => 'charge.completed',
            'data' => [
                'tx_ref' => 'FLW_TEST123',
                'status' => 'successful',
            ],
        ]);

        $result = $this->gateway->handleWebhook($payload);

        $this->assertTrue($result->success);
        $this->assertEquals('charge.completed', $result->event);

        $transaction = Transaction::where('reference', 'FLW_TEST123')->first();
        $this->assertEquals('success', $transaction->status);
    }
}
