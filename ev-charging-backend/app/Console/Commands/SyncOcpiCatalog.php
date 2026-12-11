<?php

namespace App\Console\Commands;

use App\Models\OcpiPartner;
use App\Services\Ocpi\CatalogSync;
use Illuminate\Console\Command;

class SyncOcpiCatalog extends Command
{
    protected $signature = 'ocpi:sync-catalog';
    protected $description = 'Refresh station and tariff snapshots from connected simulated CPO partners';
    public function handle(CatalogSync $sync): int
    {
        if (!config('ocpi.enabled') || !app()->environment('local')) return self::FAILURE;
        $partners = OcpiPartner::where('is_simulated', true)->where('role', 'CPO')->get();
        if ($partners->isEmpty()) { $this->error('No simulated charging partner configured.'); return self::FAILURE; }
        $failed = false;
        foreach ($partners as $partner) {
            $ok = $sync->sync($partner); $failed = $failed || !$ok;
            $this->line($partner->country_code.'-'.$partner->party_id.': '.($ok ? 'Stations and tariffs updated.' : 'Refresh failed; previous snapshot retained.'));
        }
        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
