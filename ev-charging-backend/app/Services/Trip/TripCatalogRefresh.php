<?php

namespace App\Services\Trip;

use App\Models\{OcpiCatalogObject, OcpiPartner};
use App\Services\Ocpi\{CatalogSync, MobileCatalog};
use Illuminate\Support\Str;

class TripCatalogRefresh
{
    private array $attempted = [];

    public function __construct(private CatalogSync $sync, private MobileCatalog $catalog) {}

    public function forTrip(array $data): void
    {
        if (!config('ocpi.enabled') || !app()->environment(['local', 'testing'])) return;
        $partners = OcpiPartner::where('is_simulated', true)->where('role', 'CPO')->where('status', 'connected');
        $reference = $data['destination_charger'] ?? null;
        if ($reference) {
            if ($reference['source'] !== 'ocpi' || !Str::isUuid($reference['id'])) return;
            $location = OcpiCatalogObject::where('kind', 'locations')->find($reference['id']);
            if (!$location || !$this->catalog->visible($location)) return;
            $partners->whereKey($location->ocpi_partner_id);
        }
        // Refresh before selecting partner stops so coordinates, power and prices agree.
        foreach ($partners->get() as $partner) {
            if (!isset($this->attempted[$partner->id]) && $this->catalog->freshness($partner)['stale']) {
                $this->attempted[$partner->id] = true;
                $this->sync->sync($partner);
            }
        }
    }
}
