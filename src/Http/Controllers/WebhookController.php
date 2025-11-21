<?php

namespace SoftPayment\PaymentGateways\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use SoftPayment\PaymentGateways\PaymentGatewayManager;
use SoftPayment\PaymentGateways\Dtos\WebhookPayload;

class WebhookController extends Controller
{
    protected PaymentGatewayManager $paymentManager;

    public function __construct(PaymentGatewayManager $paymentManager)
    {
        $this->paymentManager = $paymentManager;
    }

    public function paystack(Request $request): JsonResponse
    {
        $gateway = $this->paymentManager->gateway('paystack');
        $payload = WebhookPayload::fromArray($request->all());
        $result = $gateway->handleWebhook($payload);

        return response()->json($result->toArray(), $result->success ? 200 : 400);
    }

    public function flutterwave(Request $request): JsonResponse
    {
        $gateway = $this->paymentManager->gateway('flutterwave');
        $payload = WebhookPayload::fromArray($request->all());
        $result = $gateway->handleWebhook($payload);

        return response()->json($result->toArray(), $result->success ? 200 : 400);
    }

    public function monnify(Request $request): JsonResponse
    {
        $gateway = $this->paymentManager->gateway('monnify');
        $payload = WebhookPayload::fromArray($request->all());
        $result = $gateway->handleWebhook($payload);

        return response()->json($result->toArray(), $result->success ? 200 : 400);
    }

    public function stripe(Request $request): JsonResponse
    {
        $gateway = $this->paymentManager->gateway('stripe');
        $payload = WebhookPayload::fromArray($request->all());
        $result = $gateway->handleWebhook($payload);

        return response()->json($result->toArray(), $result->success ? 200 : 400);
    }

    public function paypal(Request $request): JsonResponse
    {
        $gateway = $this->paymentManager->gateway('paypal');
        $payload = WebhookPayload::fromArray($request->all());
        $result = $gateway->handleWebhook($payload);

        return response()->json($result->toArray(), $result->success ? 200 : 400);
    }

    public function pesapal(Request $request): JsonResponse
    {
        $gateway = $this->paymentManager->gateway('pesapal');
        $payload = WebhookPayload::fromArray($request->all());
        $result = $gateway->handleWebhook($payload);

        return response()->json($result->toArray(), $result->success ? 200 : 400);
    }

    public function interswitch(Request $request): JsonResponse
    {
        $gateway = $this->paymentManager->gateway('interswitch');
        $payload = WebhookPayload::fromArray($request->all());
        $result = $gateway->handleWebhook($payload);

        return response()->json($result->toArray(), $result->success ? 200 : 400);
    }

    public function payfast(Request $request): JsonResponse
    {
        $gateway = $this->paymentManager->gateway('payfast');
        $payload = WebhookPayload::fromArray($request->all());
        $result = $gateway->handleWebhook($payload);

        return response()->json($result->toArray(), $result->success ? 200 : 400);
    }
}

