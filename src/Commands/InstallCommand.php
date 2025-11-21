<?php

namespace SoftPayment\PaymentGateways\Commands;

use Illuminate\Console\Command;

class InstallCommand extends Command
{
    protected $signature = 'payment-gateways:install';

    protected $description = 'Install the Payment Gateways package (publish config, migrations, and run migrations)';

    public function handle(): int
    {
        $this->info('Installing Payment Gateways package...');

        // Publish config
        $this->info('Publishing configuration file...');
        $this->call('vendor:publish', [
            '--tag' => 'payment-gateways-config',
            '--force' => true,
        ]);

        // Publish migrations
        $this->info('Publishing migrations...');
        $this->call('vendor:publish', [
            '--tag' => 'payment-gateways-migrations',
            '--force' => true,
        ]);

        // Run migrations
        if ($this->confirm('Do you want to run the migrations now?', true)) {
            $this->info('Running migrations...');
            $this->call('migrate');
            $this->info('Migrations completed successfully!');
        } else {
            $this->info('Migrations published. Run `php artisan migrate` when ready.');
        }

        $this->info('Payment Gateways package installed successfully!');
        $this->newLine();
        $this->info('Next steps:');
        $this->line('1. Configure your gateway credentials in config/payment-gateways.php');
        $this->line('2. Add your gateway credentials to your .env file');
        $this->line('3. If you skipped migrations, run: php artisan migrate');

        return Command::SUCCESS;
    }
}

