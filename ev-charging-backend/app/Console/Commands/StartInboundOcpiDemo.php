<?php

namespace App\Console\Commands;

use App\Models\OcpiPartner;
use App\Services\Ocpi\InboundDemoCharging;
use Illuminate\Console\Command;
use RuntimeException;

class StartInboundOcpiDemo extends Command
{
    protected $signature = 'ocpi:demo-roaming-start {token : Fictional external RFID token}';
    protected $description = 'Simulate a token tap at the local charging network and start an inbound demo session';

    public function handle(InboundDemoCharging $charging): int
    {
        if (!app()->environment(['local', 'testing']) || !config('ocpi.enabled')) {
            $this->error('Enable OCPI_DEMO_ENABLED in the local environment first.');
            return self::FAILURE;
        }
        $provider = OcpiPartner::where('country_code', 'MY')->where('party_id', 'DRV')->where('role', 'EMSP')->first();
        if (!$provider) {
            $this->error('Set up the demo driver provider with ocpi:prepare-demo --driver-provider first.');
            return self::FAILURE;
        }
        try {
            $session = $charging->start($provider, $this->argument('token'));
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());
            return self::FAILURE;
        }
        if (!$session) {
            $this->error('Driver token rejected by MY-DRV. No session started.');
            return self::FAILURE;
        }
        $this->info("Driver token authorized by MY-DRV. Simulated session started: {$session}");
        return $this->call('ocpi:demo-roaming-sync', ['session' => $session]);
    }
}
