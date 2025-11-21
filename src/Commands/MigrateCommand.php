<?php

namespace SoftPayment\PaymentGateways\Commands;

use Illuminate\Console\Command;

class MigrateCommand extends Command
{
    protected $signature = 'payment-gateways:migrate {--force : Force the operation to run in production}';

    protected $description = 'Run the Payment Gateways package migrations';

    public function handle(): int
    {
        $this->info('Running Payment Gateways migrations...');

        $force = $this->option('force');

        if ($force) {
            $this->call('migrate', ['--force' => true]);
        } else {
            $this->call('migrate');
        }

        $this->info('Migrations completed successfully!');

        return Command::SUCCESS;
    }
}

