<?php

namespace SoftPayment\PaymentGateways\Contracts;

use SoftPayment\PaymentGateways\Dtos\InitiateTransactionRequest;
use SoftPayment\PaymentGateways\Dtos\InitiateTransactionResponse;
use SoftPayment\PaymentGateways\Dtos\VerifyTransactionResponse;
use SoftPayment\PaymentGateways\Dtos\WebhookPayload;
use SoftPayment\PaymentGateways\Dtos\WebhookResponse;

interface PaymentGatewayInterface
{
    /**
     * Initialize a payment transaction
     *
     * @param InitiateTransactionRequest $request Transaction request data
     * @return InitiateTransactionResponse Response containing payment URL and other details
     */
    public function initiateTransaction(InitiateTransactionRequest $request): InitiateTransactionResponse;

    /**
     * Verify a transaction
     *
     * @param string $reference Transaction reference
     * @return VerifyTransactionResponse Transaction details
     */
    public function verifyTransaction(string $reference): VerifyTransactionResponse;

    /**
     * Handle webhook callback
     *
     * @param WebhookPayload $payload Webhook payload
     * @return WebhookResponse Processed webhook data
     */
    public function handleWebhook(WebhookPayload $payload): WebhookResponse;

    /**
     * Get the gateway name
     *
     * @return string
     */
    public function getName(): string;
}

