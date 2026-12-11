<?php

namespace App\Http\Controllers\Api\V1\Charging_Station;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Station;
use App\Models\Charger;
use App\Models\Bookmark;

class StationController extends Controller
{
    public function index(Request $request)
    {
        $query = Station::query()->with('chargers');

        if ($request->boolean('availability')) {

            $query->whereHas('chargers', function ($q) {
                $q->where('status', 'available')->whereDoesntHave('reservations', fn ($query) => $query->unreleased());
            });
        }

        if ($request->has('connector_type') && $request->input('connector_type') !== 'All') {
            $types = (array) $request->input('connector_type');

            $query->whereHas('chargers', function ($q) use ($types) {
                $q->whereIn('connector_type', $types);
            });
        }

        $query->withAvg('reviews', 'rating');
        if ($request->has('rating') && $request->input('rating') > 0) {
            $minRating = $request->input('rating');

            $query->whereRaw(
                '(SELECT AVG(rating) FROM reviews WHERE reviews.station_id = stations.id) >= ?',
                [$minRating]
            );
        }

        if ($request->has('power_output_range')) {
            $query->whereHas('chargers', function ($q) use ($request) {
                $q->where('power_output', '<=', $request->input('power_output_range'));
            });
        }

        $stations = $query->get();

        return response()->json($stations->map(fn ($station) => app(\App\Services\LocalChargerAvailability::class)->station($station)), 200);
    }

    public function search($searchText)
    {
        $similarityThreshold = 0.1;

        $stations = Station::with('chargers')
            ->selectRaw('*, GREATEST(
                similarity(name, ?),
                similarity(address, ?)
            ) as relevance_score', [$searchText, $searchText])

            ->where(function ($query) use ($searchText, $similarityThreshold) {
                $query->whereRaw('similarity(name, ?) > ?', [$searchText, $similarityThreshold])
                    ->orWhereRaw('similarity(address, ?) > ?', [$searchText, $similarityThreshold]);
            })

            ->orderByDesc('relevance_score')
            ->get();

        return response()->json($stations->map(fn ($station) => app(\App\Services\LocalChargerAvailability::class)->station($station)), 200);
    }

    // public function hybridSearch(Request $request)
    // {
    //     $query = $request->input('query');
    //     $lat = $request->input('lat');
    //     $lng = $request->input('lng');

    //     // 1. Search Local DB (Your Stations) - High Priority
    //     $localResults = Station::where('name', 'ILIB', "%{$query}%")
    //         ->orWhere('address', 'ILIB', "%{$query}%")
    //         ->limit(3)
    //         ->get()
    //         ->map(function ($s) {
    //             return [
    //                 'type' => 'station',
    //                 'title' => $s->name,
    //                 'subtitle' => $s->address,
    //                 'lat' => $s->latitude,
    //                 'lng' => $s->longitude,
    //                 'id' => $s->id
    //             ];
    //         });

    //     // 2. Search External Map (OSM/Nominatim) - Fallback
    //     $client = new \GuzzleHttp\Client();
    //     $response = $client->get("https://nominatim.openstreetmap.org/search", [
    //         'query' => [
    //             'q' => $query,
    //             'format' => 'json',
    //             'limit' => 5,
    //             'countrycodes' => 'my', // Limit to Malaysia
    //             'viewbox' => "100.0,1.0,104.0,7.0" // Optional: Biased to user location
    //         ]
    //     ]);

    //     $osmResults = collect(json_decode($response->getBody()))->map(function ($place) {
    //         return [
    //             'type' => 'place',
    //             'title' => $place->display_name, // e.g., "Pavilion KL..."
    //             'subtitle' => 'Global Location',
    //             'lat' => $place->lat,
    //             'lng' => $place->lon,
    //             'id' => null
    //         ];
    //     });

    //     // 3. Merge: Local stations on top, general places below
    //     return response()->json([
    //         'data' => $localResults->merge($osmResults)
    //     ]);
    // }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
        $station = Station::with('chargers')->find($id);

        return response()->json($station ? app(\App\Services\LocalChargerAvailability::class)->station($station) : null, 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
