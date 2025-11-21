<?php

namespace SoftPayment\PaymentGateways;

use Illuminate\Support\ServiceProvider;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class PaymentGatewaysServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('payment-gateways')
            ->hasConfigFile()
            ->hasMigrations([
                'create_transactions_table',
                'create_transaction_logs_table',
            ])
            ->hasRoute('webhooks')
            ->hasCommand(\SoftPayment\PaymentGateways\Commands\InstallCommand::class)
            ->hasCommand(\SoftPayment\PaymentGateways\Commands\PublishCommand::class)
            ->hasCommand(\SoftPayment\PaymentGateways\Commands\MigrateCommand::class);
    }

    public function bootingPackage(): void
    {
        $this->app->singleton(PaymentGatewayManager::class, function ($app) {
            return new PaymentGatewayManager($app);
        });
    }
}

