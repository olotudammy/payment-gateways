<?php

namespace SoftPayment\PaymentGateways\Gateways;

use Illuminate\Support\Facades\Log;
use SoftPayment\PaymentGateways\Contracts\PaymentGatewayInterface;
use SoftPayment\PaymentGateways\Models\Transaction;
use SoftPayment\PaymentGateways\Models\TransactionLog;
use SoftPayment\PaymentGateways\Dtos\InitiateTransactionRequest;
use SoftPayment\PaymentGateways\Dtos\InitiateTransactionResponse;
use Illuminate\Support\Facades\Http;

abstract class BaseGateway implements PaymentGatewayInterface
{
    protected $app;
    protected string $gatewayName;
    protected array $config;
    protected string $errorLogPath;

    public function __construct($app)
    {
        $this->app = $app;
        $this->gatewayName = $this->getName();
        $this->config = config("payment-gateways.gateways.{$this->gatewayName}", []);
        $this->errorLogPath = storage_path('logs/payment-gateay-log.log');
    }

    /**
     * Make HTTP request to gateway
     *
     * @param string $method HTTP method
     * @param string $url Endpoint URL
     * @param array $data Request data
     * @param array $headers Additional headers
     * @return array
     */
    protected function makeRequest(string $method, string $url, array $data = [], array $headers = []): array
    {
        $requestId = uniqid('req_', true);
        $startTime = microtime(true);

        try {
            $defaultHeaders = $this->getDefaultHeaders();
            $mergedHeaders = array_merge($defaultHeaders, $headers);

            $response = Http::withHeaders($mergedHeaders)
                ->timeout(30)
                ->{strtolower($method)}($url, $data);

            $duration = (microtime(true) - $startTime) * 1000; // in milliseconds

            $responseData = [
                'success' => $response->successful(),
                'status' => $response->status(),
                'data' => $response->json() ?? $response->body(),
                'headers' => $response->headers(),
            ];

            // Log the request and response
            $this->logTransaction($requestId, $method, $url, $data, $responseData, $duration);

            return $responseData;
        } catch (\Exception $e) {
            $duration = (microtime(true) - $startTime) * 1000;

            $errorResponse = [
                'success' => false,
                'status' => 0,
                'data' => ['error' => $e->getMessage()],
                'headers' => [],
            ];

            $this->logTransaction($requestId, $method, $url, $data, $errorResponse, $duration);

            throw $e;
        }
    }

    /**
     * Get default headers for API requests
     *
     * @return array
     */
    abstract protected function getDefaultHeaders(): array;

    /**
     * Get base URL for the gateway
     *
     * @return string
     */
    abstract protected function getBaseUrl(): string;

    /**
     * Log transaction request and response
     *
     * @param string $requestId
     * @param string $method
     * @param string $url
     * @param array $requestData
     * @param array $responseData
     * @param float $duration
     * @return void
     */
    protected function logTransaction(
        string $requestId,
        string $method,
        string $url,
        array $requestData,
        array $responseData,
        float $duration
    ): void {
        TransactionLog::create([
            'gateway' => $this->gatewayName,
            'request_id' => $requestId,
            'method' => $method,
            'url' => $url,
            'request_data' => $requestData,
            'response_data' => $responseData,
            'status_code' => $responseData['status'] ?? 0,
            'duration_ms' => $duration,
        ]);
    }

    /**
     * Create or update transaction record
     *
     * @param InitiateTransactionRequest $request
     * @param InitiateTransactionResponse $response
     * @param array $gatewayResponse
     * @return Transaction
     */
    protected function createTransaction(
        InitiateTransactionRequest $request,
        InitiateTransactionResponse $response,
        array $gatewayResponse = []
    ): Transaction {
        return Transaction::create([
            'user_id' => $request->userId,
            'gateway' => $this->gatewayName,
            'reference' => $response->reference ?? $request->reference,
            'amount' => $request->amount,
            'currency' => $request->currency ?? 'NGN',
            'status' => 'pending',
            'customer_email' => $request->email,
            'customer_name' => $request->customerName,
            'metadata' => $request->metadata,
            'gateway_response' => $gatewayResponse ?: $response->gatewayResponse,
        ]);
    }

    /**
     * Update transaction status
     *
     * @param string $reference
     * @param string $status
     * @param array $gatewayResponse
     * @return Transaction|null
     */
    protected function updateTransaction(string $reference, string $status, array $gatewayResponse = []): ?Transaction
    {
        $transaction = Transaction::where('reference', $reference)
            ->where('gateway', $this->gatewayName)
            ->first();

        if ($transaction) {
            $transaction->update([
                'status' => $status,
                'gateway_response' => array_merge($transaction->gateway_response ?? [], $gatewayResponse),
            ]);
        }

        return $transaction;
    }

    /**
     * Generate a unique reference if not provided
     *
     * @param string|null $reference
     * @param string $prefix
     * @return string
     */
    protected function generateReference(?string $reference = null, string $prefix = 'REF'): string
    {
        return $reference ?? $prefix . '_' . uniqid();
    }

    /**
     * Log gateway errors to dedicated log file
     *
     * @param string $action
     * @param \Throwable $exception
     * @return void
     */
    protected function logGatewayError(string $action, \Throwable $exception): void
    {
        $logDirectory = dirname($this->errorLogPath);

        if (!is_dir($logDirectory)) {
            @mkdir($logDirectory, 0755, true);
        }

        Log::build([
            'driver' => 'single',
            'path' => $this->errorLogPath,
            'level' => 'error',
        ])->error(
            sprintf('[%s] %s failed', strtoupper($this->gatewayName ?? 'gateway'), $action),
            [
                'gateway' => $this->gatewayName,
                'action' => $action,
                'message' => $exception->getMessage(),
                'trace' => $exception->getTraceAsString(),
            ]
        );
    }
}

