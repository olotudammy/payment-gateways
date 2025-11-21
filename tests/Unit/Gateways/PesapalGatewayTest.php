<?php

namespace SoftPayment\PaymentGateways\Tests\Unit\Gateways;

use Illuminate\Support\Facades\Http;
use SoftPayment\PaymentGateways\Dtos\InitiateTransactionRequest;
use SoftPayment\PaymentGateways\Dtos\WebhookPayload;
use SoftPayment\PaymentGateways\Gateways\PesapalGateway;
use SoftPayment\PaymentGateways\Models\Transaction;
use SoftPayment\PaymentGateways\Tests\TestCase;

class PesapalGatewayTest extends TestCase
{
    protected PesapalGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gateway = new PesapalGateway(app());
    }

    protected function fakeTokenAndEndpoints(array $endpoints): void
    {
        $fakes = [
            'cybqa.pesapal.com/pesapalv3/api/Auth/RequestToken' => Http::response([
                'token' => 'pesapal_token',
                'expires_in' => 1800,
            ], 200),
        ];

        $fakes = array_merge($fakes, $endpoints);

        Http::fake($fakes);
    }

    public function test_can_initiate_transaction(): void
    {
        $this->fakeTokenAndEndpoints([
            'cybqa.pesapal.com/pesapalv3/api/Transactions/SubmitOrderRequest' => Http::response([
                'redirect_url' => 'https://pesapal.test/redirect',
                'order_tracking_id' => 'PESAPAL_TRACK_123',
            ], 200),
        ]);

        $request = InitiateTransactionRequest::fromArray([
            'amount' => 250,
            'email' => 'pesapal@example.com',
            'currency' => 'KES',
        ]);

        $result = $this->gateway->initiateTransaction($request);

        $this->assertTrue($result->success);
        $this->assertEquals('PESAPAL_TRACK_123', $result->reference);

        $transaction = Transaction::where('reference', 'PESAPAL_TRACK_123')->first();
        $this->assertNotNull($transaction);
        $this->assertEquals('pesapal', $transaction->gateway);
    }

    public function test_can_verify_transaction(): void
    {
        Transaction::create([
            'gateway' => 'pesapal',
            'reference' => 'PESAPAL_TRACK_123',
            'amount' => 250,
            'currency' => 'KES',
            'status' => 'pending',
        ]);

        $this->fakeTokenAndEndpoints([
            'cybqa.pesapal.com/pesapalv3/api/Transactions/GetTransactionStatus/PESAPAL_TRACK_123' => Http::response([
                'status_code' => 1,
                'amount' => 250,
                'currency' => 'KES',
            ], 200),
        ]);

        $result = $this->gateway->verifyTransaction('PESAPAL_TRACK_123');

        $this->assertTrue($result->success);
        $this->assertEquals('success', $result->status);

        $transaction = Transaction::where('reference', 'PESAPAL_TRACK_123')->first();
        $this->assertEquals('success', $transaction->status);
    }

    public function test_can_handle_webhook(): void
    {
        Transaction::create([
            'gateway' => 'pesapal',
            'reference' => 'PESAPAL_TRACK_123',
            'amount' => 250,
            'currency' => 'KES',
            'status' => 'pending',
        ]);

        $payload = WebhookPayload::fromArray([
            'eventType' => 'IPN_TRANSACTION',
            'data' => [
                'order_tracking_id' => 'PESAPAL_TRACK_123',
                'status_code' => 1,
            ],
        ]);

        $response = $this->gateway->handleWebhook($payload);

        $this->assertTrue($response->success);
        $this->assertEquals('success', $response->status);

        $transaction = Transaction::where('reference', 'PESAPAL_TRACK_123')->first();
        $this->assertEquals('success', $transaction->status);
    }
}

