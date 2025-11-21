<?php

namespace SoftPayment\PaymentGateways\Tests\Feature;

use SoftPayment\PaymentGateways\Models\Transaction;
use SoftPayment\PaymentGateways\Models\TransactionLog;
use SoftPayment\PaymentGateways\Tests\TestCase;

class TransactionModelTest extends TestCase
{
    public function test_can_create_transaction(): void
    {
        $transaction = Transaction::create([
            'gateway' => 'paystack',
            'reference' => 'ref_test123',
            'amount' => 1000.50,
            'currency' => 'NGN',
            'status' => 'pending',
            'customer_email' => 'test@example.com',
            'customer_name' => 'Test User',
            'metadata' => ['order_id' => 123],
            'gateway_response' => ['data' => 'test'],
        ]);

        $this->assertDatabaseHas('transactions', [
            'gateway' => 'paystack',
            'reference' => 'ref_test123',
            'status' => 'pending',
        ]);

        $this->assertEquals(1000.50, $transaction->amount);
        $this->assertEquals('NGN', $transaction->currency);
        $this->assertIsArray($transaction->metadata);
        $this->assertIsArray($transaction->gateway_response);
    }

    public function test_can_create_transaction_with_user_id(): void
    {
        $transaction = Transaction::create([
            'user_id' => 1,
            'gateway' => 'paystack',
            'reference' => 'ref_test456',
            'amount' => 2000,
            'currency' => 'NGN',
            'status' => 'pending',
            'customer_email' => 'user@example.com',
        ]);

        $this->assertDatabaseHas('transactions', [
            'user_id' => 1,
            'gateway' => 'paystack',
            'reference' => 'ref_test456',
        ]);

        $this->assertEquals(1, $transaction->user_id);
    }

    public function test_transaction_has_logs_relationship(): void
    {
        $transaction = Transaction::create([
            'gateway' => 'paystack',
            'reference' => 'ref_test123',
            'amount' => 1000,
            'currency' => 'NGN',
            'status' => 'pending',
        ]);

        TransactionLog::create([
            'gateway' => 'paystack',
            'request_id' => 'req_123',
            'method' => 'POST',
            'url' => 'https://api.paystack.co/transaction/initialize',
            'reference' => 'ref_test123',
        ]);

        $logs = $transaction->logs;
        $this->assertCount(1, $logs);
        $this->assertEquals('req_123', $logs->first()->request_id);
    }
}

