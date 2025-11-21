# Payment Gateways

A Laravel package for integrating multiple payment gateways with a clean, extensible interface. Supports Paystack, Flutterwave, Monnify, Stripe, PayPal, Pesapal, Interswitch, and is easily extensible to add any payment gateway from any country.

[![Tests](https://github.com/olotudammy/payment-gateways/workflows/Tests/badge.svg)](https://github.com/olotudammy/payment-gateways/actions)

## Features

- 🚀 Support for multiple payment gateways (Paystack, Flutterwave, Monnify, Stripe, PayPal, Pesapal, Interswitch, PayFast)
- 🌍 Country-agnostic - add any payment gateway from any country
- 🔌 Easy to extend with new gateways (programming to an interface)
- 📊 Transaction tracking and logging
- 🔔 Webhook support for all gateways
- ✅ Transaction verification
- 🧪 Comprehensive test coverage

## Installation

```bash
composer require olotudammy/payment-gateways
```

### Quick Install

Run the install command to set up everything at once:

```bash
php artisan payment-gateways:install
```

This command will:
- Publish the configuration file
- Publish the migrations
- Optionally run the migrations

### Manual Installation

If you prefer to install manually:

**1. Publish configuration and migrations:**

```bash
php artisan payment-gateways:publish
```

Or publish individually:

```bash
# Publish config only
php artisan vendor:publish --tag="payment-gateways-config"

# Publish migrations only
php artisan vendor:publish --tag="payment-gateways-migrations"
```

**2. Run migrations:**

```bash
php artisan payment-gateways:migrate
```

Or use the standard Laravel command:

```bash
php artisan migrate
```

## Configuration

After publishing, configure your gateway credentials in `config/payment-gateways.php`:

```php
return [
    'default_gateway' => 'paystack',
    
    'gateways' => [
        'paystack' => [
            'test_mode' => env('PAYSTACK_TEST_MODE', true),
            'public_key' => env('PAYSTACK_PUBLIC_KEY', ''),
            'secret_key' => env('PAYSTACK_SECRET_KEY', ''),
        ],
        // ... other gateways
    ],
];
```

## Usage

### Basic Usage

```php
use SoftPayment\PaymentGateways\Facades\PaymentGateway;

// Using default gateway
$gateway = PaymentGateway::default();

// Or specify a gateway
$gateway = PaymentGateway::gateway('paystack');
```

### Initiate Transaction

The package uses DTOs (Data Transfer Objects) for type safety and better structure:

```php
use SoftPayment\PaymentGateways\Facades\PaymentGateway;
use SoftPayment\PaymentGateways\Dtos\InitiateTransactionRequest;

// Create request using DTO
$request = InitiateTransactionRequest::fromArray([
    'amount' => 1000, // Amount in base currency
    'email' => 'customer@example.com',
    'reference' => 'unique_ref_123', // Optional, auto-generated if not provided
    'callback_url' => 'https://yoursite.com/callback', // Optional
    'user_id' => auth()->id(), // Optional, track which user initiated the transaction
    'metadata' => ['order_id' => 123], // Optional
]);

// Or create directly
$request = new InitiateTransactionRequest(
    amount: 1000,
    email: 'customer@example.com',
    reference: 'unique_ref_123',
    callbackUrl: 'https://yoursite.com/callback',
    userId: auth()->id(), // Track the authenticated user
    metadata: ['order_id' => 123]
);

$result = PaymentGateway::gateway('paystack')->initiateTransaction($request);

if ($result->success) {
    return redirect($result->paymentUrl);
}
```

### Verify Transaction

```php
use SoftPayment\PaymentGateways\Dtos\VerifyTransactionResponse;

$result = PaymentGateway::gateway('paystack')->verifyTransaction('unique_ref_123');

if ($result->success && $result->status === 'success') {
    // Transaction successful
    $amount = $result->amount;
    $currency = $result->currency;
}
```

### Webhooks

Webhook routes are automatically registered:

- `/webhooks/paystack`
- `/webhooks/flutterwave`
- `/webhooks/monnify`
- `/webhooks/stripe`
- `/webhooks/paypal`
- `/webhooks/pesapal`
- `/webhooks/interswitch`
- `/webhooks/payfast`

Configure these URLs in your gateway dashboards.

### Using Dependency Injection

```php
use SoftPayment\PaymentGateways\PaymentGatewayManager;
use SoftPayment\PaymentGateways\Dtos\InitiateTransactionRequest;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentGatewayManager $paymentManager
    ) {}
    
    public function pay(Request $request)
    {
        $gateway = $this->paymentManager->gateway('paystack');
        
        $transactionRequest = InitiateTransactionRequest::fromArray([
            'amount' => $request->amount,
            'email' => $request->email,
            'user_id' => auth()->id(), // Track the authenticated user
            'metadata' => ['order_id' => $request->order_id],
        ]);
        
        $result = $gateway->initiateTransaction($transactionRequest);
        
        if ($result->success) {
            return redirect($result->paymentUrl);
        }
    }
}
```

## Models

### Transaction

```php
use SoftPayment\PaymentGateways\Models\Transaction;

$transaction = Transaction::where('reference', 'ref_123')->first();
$logs = $transaction->logs; // Get related transaction logs

// Get user's transactions
$userTransactions = Transaction::where('user_id', auth()->id())->get();

// Get the user who made the transaction
$user = $transaction->user;
```

### TransactionLog

```php
use SoftPayment\PaymentGateways\Models\TransactionLog;

$logs = TransactionLog::where('gateway', 'paystack')->get();
```

## DTOs (Data Transfer Objects)

The package uses DTOs for type safety and better structure:

- `InitiateTransactionRequest` - Request data for initiating transactions
- `InitiateTransactionResponse` - Response from transaction initiation
- `VerifyTransactionResponse` - Response from transaction verification
- `WebhookPayload` - Webhook payload data
- `WebhookResponse` - Webhook processing response

All DTOs have `fromArray()` and `toArray()` methods for easy conversion.

## Adding New Gateways

The package is designed to be easily extensible. You can add payment gateways from any country by following these steps:

1. Create a new gateway class extending `BaseGateway`:

```php
namespace SoftPayment\PaymentGateways\Gateways;

use SoftPayment\PaymentGateways\Dtos\InitiateTransactionRequest;
use SoftPayment\PaymentGateways\Dtos\InitiateTransactionResponse;
use SoftPayment\PaymentGateways\Dtos\VerifyTransactionResponse;
use SoftPayment\PaymentGateways\Dtos\WebhookPayload;
use SoftPayment\PaymentGateways\Dtos\WebhookResponse;

class NewGateway extends BaseGateway
{
    public function getName(): string
    {
        return 'newgateway';
    }
    
    protected function getBaseUrl(): string
    {
        return 'https://api.newgateway.com';
    }
    
    protected function getDefaultHeaders(): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->config['api_key'],
        ];
    }
    
    public function initiateTransaction(InitiateTransactionRequest $request): InitiateTransactionResponse
    {
        // Implement gateway-specific logic
        // Return InitiateTransactionResponse::success() or ::failure()
    }
    
    public function verifyTransaction(string $reference): VerifyTransactionResponse
    {
        // Implement gateway-specific logic
        // Return VerifyTransactionResponse::success() or ::failure()
    }
    
    public function handleWebhook(WebhookPayload $payload): WebhookResponse
    {
        // Implement gateway-specific logic
        // Return WebhookResponse::success() or ::failure()
    }
}
```

2. Register it in `PaymentGatewayManager`:

```php
protected function createGateway(string $name): PaymentGatewayInterface
{
    return match ($name) {
        'paystack' => new PaystackGateway($this->app),
        'flutterwave' => new FlutterwaveGateway($this->app),
        'monnify' => new MonnifyGateway($this->app),
        'newgateway' => new NewGateway($this->app),
        default => throw new InvalidArgumentException("Gateway [{$name}] is not supported."),
    };
}
```

3. Add configuration in `config/payment-gateways.php`:

```php
'gateways' => [
    // ... existing gateways
    'newgateway' => [
        'test_mode' => env('NEWGATEWAY_TEST_MODE', true),
        'api_key' => env('NEWGATEWAY_API_KEY', ''),
        'secret_key' => env('NEWGATEWAY_SECRET_KEY', ''),
    ],
],
```

4. (Optional) Add webhook route in `routes/webhooks.php`:

```php
Route::post('/webhooks/newgateway', [WebhookController::class, 'newgateway'])
    ->name('payment.webhooks.newgateway');
```

## Artisan Commands

The package includes several helpful Artisan commands:

### Install Command

Install the package (publishes config, migrations, and optionally runs migrations):

```bash
php artisan payment-gateways:install
```

### Publish Command

Publish all package resources (config and migrations):

```bash
php artisan payment-gateways:publish
```

Use `--force` to overwrite existing files:

```bash
php artisan payment-gateways:publish --force
```

### Migrate Command

Run the package migrations:

```bash
php artisan payment-gateways:migrate
```

Use `--force` to run in production:

```bash
php artisan payment-gateways:migrate --force
```

## Testing

First, install dependencies:

```bash
composer install
```

Then run the tests:

```bash
# Run all tests
composer test
# or
./vendor/bin/phpunit

# Run only unit tests
composer test:unit
# or
./vendor/bin/phpunit --testsuite=Unit

# Run only feature tests
composer test:feature
# or
./vendor/bin/phpunit --testsuite=Feature
```

## Requirements

- PHP 8.1+ (tested on 8.1, 8.2, 8.3)
- Laravel 10.x, 11.x, or 12.x

## License

MIT
