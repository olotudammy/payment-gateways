<?php

namespace SoftPayment\PaymentGateways\Commands;

use Illuminate\Console\Command;

class PublishCommand extends Command
{
    protected $signature = 'payment-gateways:publish {--force : Overwrite existing files}';

    protected $description = 'Publish all Payment Gateways package resources (config, migrations)';

    public function handle(): int
    {
        $this->info('Publishing Payment Gateways package resources...');

        $force = $this->option('force');

        // Publish config
        $this->info('Publishing configuration file...');
        $this->call('vendor:publish', [
            '--tag' => 'payment-gateways-config',
            '--force' => $force,
        ]);

        // Publish migrations
        $this->info('Publishing migrations...');
        $this->call('vendor:publish', [
            '--tag' => 'payment-gateways-migrations',
            '--force' => $force,
        ]);

        $this->info('All resources published successfully!');

        return Command::SUCCESS;
    }
}

