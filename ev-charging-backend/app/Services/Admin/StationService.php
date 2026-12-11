<?php

namespace App\Services\Admin;

use App\Models\Station;
use App\Models\Charger;
use App\Exceptions\GeocodingException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

/**
 * Service for managing charging stations
 * 
 * Handles business logic for station CRUD operations including:
 * - Station creation WITHOUT chargers (chargers are created by OCPP server)
 * - Geocoding addresses using Google Maps API
 * - Image upload and management
 * - Station deletion with charger detachment (not deletion)
 * - Search, filter, and sort functionality
 */
class StationService
{
    /**
     * Geocoding service for address resolution
     *
     * @var GeocodingService
     */
    protected GeocodingService $geocodingService;

    /**
     * Initialize StationService with dependencies
     *
     * @param GeocodingService $geocodingService
     */
    public function __construct(GeocodingService $geocodingService)
    {
        $this->geocodingService = $geocodingService;
    }

    /**
     * Get paginated list of stations with filters
     *
     * @param array $filters Filter parameters (search, status, location, operator, connector_type, sort_by, sort_order, per_page)
     * @param \App\Models\Admin|null $admin The authenticated admin (for white label filtering)
     * @return LengthAwarePaginator Paginated stations
     */
    public function getStations(array $filters, $admin = null): LengthAwarePaginator
    {
        $query = Station::with(['chargers']);

        // Apply white label admin scope - only show their own stations
        if ($admin && $admin->role === 'wl_admin') {
            $query->forAdmin($admin->id);
        }

        // Apply search filter
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%")
                  ->orWhere('operator', 'like', "%{$search}%");
            });
        }

        // Apply location filter
        if (!empty($filters['location'])) {
            $query->where('address', 'like', "%{$filters['location']}%");
        }

        // Apply operator filter
        if (!empty($filters['operator'])) {
            $query->where('operator', $filters['operator']);
        }

        // Apply connector type filter
        if (!empty($filters['connector_type'])) {
            $query->whereHas('chargers', function ($q) use ($filters) {
                $q->where('connector_type', $filters['connector_type']);
            });
        }

        // Get all stations first for status filtering and sorting
        $stations = $query->get();

        // Apply status filter (derived from chargers)
        if (!empty($filters['status'])) {
            $stations = $stations->filter(function ($station) use ($filters) {
                return $station->operational_status === $filters['status'];
            });
        }

        // Apply sorting
        $sortBy = $filters['sort_by'] ?? 'name';
        $sortOrder = $filters['sort_order'] ?? 'asc';

        if ($sortBy === 'status') {
            $stations = $sortOrder === 'asc' 
                ? $stations->sortBy('operational_status')
                : $stations->sortByDesc('operational_status');
        } else {
            $stations = $sortOrder === 'asc'
                ? $stations->sortBy($sortBy)
                : $stations->sortByDesc($sortBy);
        }

        // Manual pagination
        $perPage = $filters['per_page'] ?? 15;
        $currentPage = request()->input('page', 1);
        $total = $stations->count();
        
        $stations = $stations->forPage($currentPage, $perPage)->values();

        return new \Illuminate\Pagination\LengthAwarePaginator(
            $stations,
            $total,
            $perPage,
            $currentPage,
            ['path' => request()->url(), 'query' => request()->query()]
        );
    }

    /**
     * Get single station with chargers
     *
     * @param int $id Station ID
     * @return Station Station model with chargers loaded
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function getStation(int $id): Station
    {
        return Station::with(['chargers'])->findOrFail($id);
    }

    /**
     * Create new station WITHOUT chargers
     * 
     * Note: Chargers are created automatically by the OCPP server when VCP connects.
     * Admins can later attach existing chargers to this station.
     *
     * @param array $data Station data (name, operator, address, picture, operating_hours, admin_id)
     * @return Station Created station
     * @throws GeocodingException If address geocoding fails
     */
    public function createStation(array $data): Station
    {
        return DB::transaction(function () use ($data) {
            // Geocode the address to get coordinates
            try {
                $coordinates = $this->geocodingService->geocodeAddress($data['address']);
                $data['latitude'] = $coordinates['latitude'];
                $data['longitude'] = $coordinates['longitude'];
            } catch (GeocodingException $e) {
                Log::error('Failed to geocode address during station creation', [
                    'address' => $data['address'],
                    'error' => $e->getMessage(),
                ]);
                throw $e;
            }

            // Handle image upload if provided
            if (isset($data['picture']) && $data['picture'] instanceof \Illuminate\Http\UploadedFile) {
                $data['picture'] = $data['picture']->store('stations', 'public');
            }

            // Create station WITHOUT chargers
            // admin_id is set by the controller based on authenticated user
            $station = Station::create([
                'admin_id' => $data['admin_id'] ?? null,
                'name' => $data['name'],
                'operator' => $data['operator'],
                'address' => $data['address'],
                'picture' => $data['picture'] ?? null,
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'operating_hours' => $data['operating_hours'],
            ]);

            // Load chargers relationship (will be empty for new stations)
            $station->load('chargers');

            return $station;
        });
    }

    /**
     * Update existing station
     *
     * @param int $id Station ID
     * @param array $data Updated station data
     * @return Station Updated station
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     * @throws GeocodingException If address geocoding fails
     */
    public function updateStation(int $id, array $data): Station
    {
        return DB::transaction(function () use ($id, $data) {
            $station = Station::findOrFail($id);

            // Re-geocode if address changed
            if (isset($data['address']) && $data['address'] !== $station->address) {
                try {
                    $coordinates = $this->geocodingService->geocodeAddress($data['address']);
                    $data['latitude'] = $coordinates['latitude'];
                    $data['longitude'] = $coordinates['longitude'];
                } catch (GeocodingException $e) {
                    Log::error('Failed to geocode address during station update', [
                        'station_id' => $id,
                        'address' => $data['address'],
                        'error' => $e->getMessage(),
                    ]);
                    throw $e;
                }
            }

            // Handle image upload if provided
            if (isset($data['picture']) && $data['picture'] instanceof \Illuminate\Http\UploadedFile) {
                // Delete old image if exists
                if ($station->picture) {
                    Storage::disk('public')->delete($station->picture);
                }
                $data['picture'] = $data['picture']->store('stations', 'public');
            }

            // Update station
            $station->update($data);

            // Reload chargers relationship
            $station->load('chargers');

            return $station;
        });
    }

    /**
     * Delete station and DETACH all chargers (not delete them)
     * 
     * Important: This detaches chargers from the station but does NOT delete them.
     * Chargers become unattached and can be reassigned to other stations.
     *
     * @param int $id Station ID
     * @return bool True if deletion successful
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function deleteStation(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $station = Station::findOrFail($id);

            // Detach all chargers (set station_id to null)
            Charger::where('station_id', $station->id)->update(['station_id' => null]);

            // Delete station image if exists
            if ($station->picture) {
                Storage::disk('public')->delete($station->picture);
            }

            // Delete station
            return $station->delete();
        });
    }

    /**
     * Calculate derived operational status from chargers
     * 
     * Station is "active" if at least one charger has operational_status = "Operational"
     * Station is "inactive" if all chargers are "Under Maintenance" or "Not Operational"
     *
     * @param Station $station Station model with chargers loaded
     * @return string "active" or "inactive"
     */
    private function calculateStationStatus(Station $station): string
    {
        $station->loadMissing('chargers');
        
        $hasOperationalCharger = $station->chargers()
            ->where('operational_status', Charger::OPERATIONAL_STATUS_OPERATIONAL)
            ->exists();
        
        return $hasOperationalCharger ? 'active' : 'inactive';
    }
}
