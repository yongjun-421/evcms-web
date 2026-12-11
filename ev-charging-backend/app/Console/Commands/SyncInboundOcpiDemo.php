<?php

namespace App\Console\Commands;

use App\Services\Ocpi\InboundDemoDelivery;
use Illuminate\Console\Command;
use RuntimeException;

class SyncInboundOcpiDemo extends Command
{
    protected $signature = 'ocpi:demo-roaming-sync {session : Inbound demo session ID} {--stop : Complete the session before sending its records}';
    protected $description = 'Send inbound demo sessions and final charging records to the simulated driver provider';

    public function handle(InboundDemoDelivery $delivery): int
    {
        if (!app()->environment(['local', 'testing']) || !config('ocpi.enabled')) {
            $this->error('Enable OCPI_DEMO_ENABLED in the local environment first.');
            return self::FAILURE;
        }
        $id = $this->argument('session');
        try {
            if ($this->option('stop')) $delivery->finish($id);
            $sent = $delivery->sync($id);
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());
            $this->line("To retry delivery, run ocpi:demo-roaming-sync {$id}.");
            return self::FAILURE;
        }
        if ($sent['active']) $this->info('MY-DRV received Active.');
        if ($sent['completed']) $this->info('MY-DRV received Completed.');
        if ($sent['cdr']) $this->info("MY-DRV received the final CDR: {$id}");
        return self::SUCCESS;
    }
}
