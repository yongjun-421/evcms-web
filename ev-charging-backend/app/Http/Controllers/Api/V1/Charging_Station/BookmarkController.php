<?php

namespace App\Http\Controllers\Api\V1\Charging_Station;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Charging_Station\StoreBookmarkRequest;
use App\Models\Bookmark;
use App\Models\Member;
use App\Models\OcpiCatalogObject;
use App\Services\Ocpi\MobileCatalog;
use Illuminate\Support\Facades\DB;
class BookmarkController extends Controller
{
    //
    public function index(MobileCatalog $catalog)
    {
        $bookmarks = Bookmark::where('member_id', auth()->id())
                              ->with(['station.chargers', 'ocpiLocation.partner'])
                              ->latest()
                              ->get();

        return response()->json($bookmarks->map(fn ($bookmark) => $this->view($bookmark, $catalog)),200);
    }


    public function store(StoreBookmarkRequest $request, MobileCatalog $catalog)
    {
        $data = $request->validated();
        $identity = ['member_id' => auth()->id(), 'station_id' => $data['station_id'] ?? null,
            'ocpi_location_id' => $data['ocpi_location_id'] ?? null];
        $bookmark = DB::transaction(function () use ($identity, $catalog) {
            Member::whereKey(auth()->id())->lockForUpdate()->firstOrFail();
            $snapshot = null;
            if ($identity['ocpi_location_id']) {
                $row = OcpiCatalogObject::with('partner')->findOrFail($identity['ocpi_location_id']);
                abort_unless($catalog->visible($row), 422, 'This partner charger is no longer listed.');
                $snapshot = $catalog->summary($row);
            }
            return Bookmark::firstOrCreate($identity, ['partner_snapshot' => $snapshot]);
        });

        return response()->json($this->view($bookmark, $catalog),200);
    }

    public function partner(string $id, MobileCatalog $catalog) {
        $bookmark = Bookmark::where('member_id', auth()->id())->where('ocpi_location_id', $id)->firstOrFail();
        return response()->json($this->view($bookmark, $catalog));
    }

    private function view(Bookmark $bookmark, MobileCatalog $catalog): array {
        $partner = $bookmark->ocpi_location_id !== null;
        $row = $partner ? $bookmark->ocpiLocation : null;
        $available = $partner ? $row && $catalog->visible($row) : $bookmark->station !== null;
        $station = $partner ? ($available ? $catalog->summary($row) : $bookmark->partner_snapshot) : null;
        if ($station && !$available) $station = [...$station, 'stale' => true, 'warning' => 'This saved partner charger is no longer listed.', 'connectors' => []];
        return ['id' => $bookmark->id, 'member_id' => $bookmark->member_id,
            'station_id' => $bookmark->station_id, 'ocpi_location_id' => $bookmark->ocpi_location_id,
            'source' => $partner ? 'ocpi' : 'local', 'station' => $partner || !$bookmark->station ? null
                : app(\App\Services\LocalChargerAvailability::class)->station($bookmark->station),
            'partner_station' => $station, 'unavailable' => !$available, 'created_at' => $bookmark->created_at];
    }

    public function destroy($id)
    {
        $bookmark = Bookmark::where('member_id', auth()->id())->findOrFail($id);

        $bookmark->delete();

        return response()->json(['message' => 'Bookmark deleted successfully'],200);
    }

    public function show($memberId, $stationId)
    {
        abort_unless((string) $memberId === (string) auth()->id(), 404);
        $bookmark = Bookmark::where('member_id', auth()->id())
            ->where('station_id', $stationId)
            ->firstOrFail();

        return response()->json($bookmark,200);
    }
}
