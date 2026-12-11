<?php

namespace App\Console\Commands;

use App\Models\OcpiPartner;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class PrepareOcpiDemo extends Command
{
    protected $signature = 'ocpi:prepare-demo {--driver-provider : Provision the external driver provider for inbound roaming}';
    protected $description = 'Provision a local fictional OCPI partner without printing its secret';

    public function handle(): int
    {
        if (!app()->environment('local') || !config('ocpi.enabled')) {
            $this->error('Enable OCPI_DEMO_ENABLED in the local environment first.');
            return self::FAILURE;
        }
        $driverProvider = $this->option('driver-provider');
        $party = $driverProvider ? 'DRV' : 'SIM';
        $origin = $driverProvider ? 'http://127.0.0.1:9001' : 'http://127.0.0.1:9000';
        $bootstrapFile = $driverProvider ? '.local/ocpi-driver-bootstrap.json' : '.local/ocpi-demo-bootstrap.json';
        $partner = OcpiPartner::firstOrNew(['country_code' => 'MY', 'party_id' => $party]);
        // Upgrade only the explicitly provisioned local simulator from the connection demo.
        if ($partner->exists && $partner->allowed_origin !== $origin) {
            $this->error('Existing partner is not the local simulator.');
            return self::FAILURE;
        }
        $partner->fill(['role' => $driverProvider ? 'EMSP' : 'CPO', 'is_simulated' => true,
            'name' => $driverProvider ? 'FYP Simulated Driver Provider' : 'FYP Simulated Charging Network']);
        if ($partner->status === 'connected') {
            $partner->save();
            $this->info('Demo partner is already connected. Use ocpi:connections to inspect it.');
            return self::SUCCESS;
        }
        $token = Str::random(48);
        $partner->fill(['status' => 'pending',
            'allowed_origin' => $origin, 'incoming_token_hash' => hash('sha256', $token),
            'incoming_token' => $token, 'outgoing_token' => null, 'bootstrap_expires_at' => now()->addHour()])->save();
        if (!is_dir(base_path('.local'))) mkdir(base_path('.local'), 0700, true);
        file_put_contents(base_path($bootstrapFile), json_encode([
            'versions_url' => config('ocpi.base_url').'/versions', 'token' => $token,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->info("Demo partner prepared. Bootstrap credentials saved in ignored {$bootstrapFile} (expires in one hour).");
        return self::SUCCESS;
    }
}
