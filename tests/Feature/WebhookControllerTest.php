<?php

namespace SoftPayment\PaymentGateways\Tests\Feature;

use SoftPayment\PaymentGateways\Models\Transaction;
use SoftPayment\PaymentGateways\Tests\TestCase;
use Illuminate\Support\Facades\Route;

class WebhookControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        // Register webhook routes
        Route::post('/webhooks/paystack', function () {
            return app(\SoftPayment\PaymentGateways\Http\Controllers\WebhookController::class)
                ->paystack(request());
        });
        
        Route::post('/webhooks/flutterwave', function () {
            return app(\SoftPayment\PaymentGateways\Http\Controllers\WebhookController::class)
                ->flutterwave(request());
        });
        
        Route::post('/webhooks/monnify', function () {
            return app(\SoftPayment\PaymentGateways\Http\Controllers\WebhookController::class)
                ->monnify(request());
        });
    }

    public function test_paystack_webhook_endpoint(): void
    {
        Transaction::create([
            'gateway' => 'paystack',
            'reference' => 'ref_test123',
            'amount' => 1000,
            'currency' => 'NGN',
            'status' => 'pending',
        ]);

        $payload = [
            'event' => 'charge.success',
            'data' => [
                'reference' => 'ref_test123',
                'status' => 'success',
            ],
        ];

        $response = $this->postJson('/webhooks/paystack', $payload);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $transaction = Transaction::where('reference', 'ref_test123')->first();
        $this->assertEquals('success', $transaction->status);
    }

    public function test_flutterwave_webhook_endpoint(): void
    {
        Transaction::create([
            'gateway' => 'flutterwave',
            'reference' => 'FLW_TEST123',
            'amount' => 1000,
            'currency' => 'NGN',
            'status' => 'pending',
        ]);

        $payload = [
            'event' => 'charge.completed',
            'data' => [
                'tx_ref' => 'FLW_TEST123',
                'status' => 'successful',
            ],
        ];

        $response = $this->postJson('/webhooks/flutterwave', $payload);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $transaction = Transaction::where('reference', 'FLW_TEST123')->first();
        $this->assertEquals('success', $transaction->status);
    }

    public function test_monnify_webhook_endpoint(): void
    {
        Transaction::create([
            'gateway' => 'monnify',
            'reference' => 'MON_TEST123',
            'amount' => 1000,
            'currency' => 'NGN',
            'status' => 'pending',
        ]);

        $payload = [
            'eventType' => 'SUCCESSFUL_TRANSACTION',
            'eventData' => [
                'transactionReference' => 'MON_TEST123',
                'paymentStatus' => 'PAID',
            ],
        ];

        $response = $this->postJson('/webhooks/monnify', $payload);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $transaction = Transaction::where('reference', 'MON_TEST123')->first();
        $this->assertEquals('success', $transaction->status);
    }
}

