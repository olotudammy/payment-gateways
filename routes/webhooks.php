<?php

use Illuminate\Support\Facades\Route;
use SoftPayment\PaymentGateways\Http\Controllers\WebhookController;

Route::post('/webhooks/paystack', [WebhookController::class, 'paystack'])
    ->name('payment.webhooks.paystack');

Route::post('/webhooks/flutterwave', [WebhookController::class, 'flutterwave'])
    ->name('payment.webhooks.flutterwave');

Route::post('/webhooks/monnify', [WebhookController::class, 'monnify'])
    ->name('payment.webhooks.monnify');

Route::post('/webhooks/stripe', [WebhookController::class, 'stripe'])
    ->name('payment.webhooks.stripe');

Route::post('/webhooks/paypal', [WebhookController::class, 'paypal'])
    ->name('payment.webhooks.paypal');

Route::post('/webhooks/pesapal', [WebhookController::class, 'pesapal'])
    ->name('payment.webhooks.pesapal');

Route::post('/webhooks/interswitch', [WebhookController::class, 'interswitch'])
    ->name('payment.webhooks.interswitch');

Route::post('/webhooks/payfast', [WebhookController::class, 'payfast'])
    ->name('payment.webhooks.payfast');

