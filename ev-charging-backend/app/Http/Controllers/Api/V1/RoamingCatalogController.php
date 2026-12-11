<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\OcpiCatalogObject;
use App\Models\OcpiPartner;
use App\Services\Ocpi\CatalogSync;
use App\Services\Ocpi\MobileCatalog;

class RoamingCatalogController extends Controller
{
    public function index(MobileCatalog $catalog)
    {
        $rows = OcpiCatalogObject::with('partner')->where('kind', 'locations')->where('present', true)->orderBy('external_id')->get();
        $data = $rows->filter(fn ($r) => $catalog->visible($r))->map(fn ($r) => $catalog->summary($r))->values();
        return response()->json(['data' => $data, 'warnings' => OcpiPartner::whereNotNull('catalog_error')->pluck('catalog_error')->unique()->values()]);
    }
    public function show(string $id, MobileCatalog $catalog)
    {
        $row = OcpiCatalogObject::with('partner')->where('kind', 'locations')->where('id', $id)->firstOrFail();
        abort_unless($catalog->visible($row), 404);
        return response()->json(['data' => $catalog->location($row)]);
    }
    public function refresh(CatalogSync $sync)
    {
        abort_unless(config('ocpi.enabled') && app()->environment(['local', 'testing']), 404);
        // Explicit local demo refresh only. Real provider scheduling is a later deployment concern.
        $partners = OcpiPartner::where('is_simulated', true)->where('role', 'CPO')->get();
        $ok = 0;
        foreach ($partners as $partner) if ($sync->sync($partner)) $ok++;
        return response()->json(['data' => ['refreshed' => $ok, 'failed' => $partners->count() - $ok],
            'message' => $ok ? 'Partner information refreshed.' : 'Could not refresh partner information. Any saved information may be out of date.']);
    }
}
