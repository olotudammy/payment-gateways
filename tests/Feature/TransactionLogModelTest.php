<?php

namespace SoftPayment\PaymentGateways\Tests\Feature;

use SoftPayment\PaymentGateways\Models\Transaction;
use SoftPayment\PaymentGateways\Models\TransactionLog;
use SoftPayment\PaymentGateways\Tests\TestCase;

class TransactionLogModelTest extends TestCase
{
    public function test_can_create_transaction_log(): void
    {
        $log = TransactionLog::create([
            'gateway' => 'paystack',
            'request_id' => 'req_test123',
            'method' => 'POST',
            'url' => 'https://api.paystack.co/transaction/initialize',
            'request_data' => ['amount' => 1000],
            'response_data' => ['status' => 'success'],
            'status_code' => 200,
            'duration_ms' => 150.5,
            'reference' => 'ref_test123',
        ]);

        $this->assertDatabaseHas('transaction_logs', [
            'gateway' => 'paystack',
            'request_id' => 'req_test123',
            'method' => 'POST',
            'status_code' => 200,
        ]);

        $this->assertIsArray($log->request_data);
        $this->assertIsArray($log->response_data);
        $this->assertEquals(150.5, $log->duration_ms);
    }

    public function test_transaction_log_has_transaction_relationship(): void
    {
        $transaction = Transaction::create([
            'gateway' => 'paystack',
            'reference' => 'ref_test123',
            'amount' => 1000,
            'currency' => 'NGN',
            'status' => 'pending',
        ]);

        $log = TransactionLog::create([
            'gateway' => 'paystack',
            'request_id' => 'req_123',
            'method' => 'POST',
            'url' => 'https://api.paystack.co/transaction/initialize',
            'reference' => 'ref_test123',
        ]);

        $relatedTransaction = $log->transaction;
        $this->assertNotNull($relatedTransaction);
        $this->assertEquals('ref_test123', $relatedTransaction->reference);
    }
}

