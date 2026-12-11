<?php

namespace App\Services\Admin;

use App\Models\Vehicle;
use Illuminate\Http\Request;

class VehicleService
{
    /**
     * Get a paginated, searchable, filterable, and sortable list of all vehicles registered by members.
     *
     * @param Request $request The request object containing query parameters.
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function listVehicles(Request $request)
    {
        $query = Vehicle::query()
            ->with(['member', 'model.brand']);

        // Search functionality
        if ($request->filled('search')) {
            $searchTerm = $request->input('search');
            $query->where(function ($q) use ($searchTerm) {
                $q->where('license_plate', 'ilike', '%' . $searchTerm . '%')
                  ->orWhereHas('member', function ($memberQuery) use ($searchTerm) {
                      $memberQuery->where('full_name', 'ilike', '%' . $searchTerm . '%')
                                   ->orWhere('email', 'ilike', '%' . $searchTerm . '%');
                  })
                  ->orWhereHas('model', function ($modelQuery) use ($searchTerm) {
                      $modelQuery->where('name', 'ilike', '%' . $searchTerm . '%')
                                  ->orWhereHas('brand', function ($brandQuery) use ($searchTerm) {
                                      $brandQuery->where('name', 'ilike', '%' . $searchTerm . '%');
                                  });
                  });
            });
        }

        // Filter by member
        if ($request->filled('member_id')) {
            $query->where('member_id', $request->input('member_id'));
        }

        // Filter by brand
        if ($request->filled('brand_id')) {
            $query->whereHas('model', function ($modelQuery) use ($request) {
                $modelQuery->where('vehicle_brand_id', $request->input('brand_id'));
            });
        }

        // Sorting functionality
        $sortBy = $request->input('sortBy', 'id');
        $sortDirection = $request->input('sortDirection', 'desc');

        // Map frontend sort keys to database columns
        // Direct columns
        $directSortColumns = ['id', 'license_plate', 'is_default', 'created_at'];
        
        // Relationship-based sorting - use leftJoin to avoid breaking eager loading
        switch ($sortBy) {
            case 'owner':
            case 'member_name':
                // Sort by member's full name
                $query->leftJoin('members', 'vehicles.member_id', '=', 'members.id')
                      ->select('vehicles.*')
                      ->orderBy('members.full_name', $sortDirection);
                break;
                
            case 'brand':
            case 'brand_name':
                // Sort by brand name
                $query->leftJoin('vehicle_models', 'vehicles.model_id', '=', 'vehicle_models.id')
                      ->leftJoin('vehicle_brands', 'vehicle_models.vehicle_brand_id', '=', 'vehicle_brands.id')
                      ->select('vehicles.*')
                      ->orderBy('vehicle_brands.name', $sortDirection);
                break;
                
            case 'model':
            case 'model_name':
                // Sort by model name
                $query->leftJoin('vehicle_models', 'vehicles.model_id', '=', 'vehicle_models.id')
                      ->select('vehicles.*')
                      ->orderBy('vehicle_models.name', $sortDirection);
                break;
                
            case 'year':
                // Sort by model year
                $query->leftJoin('vehicle_models', 'vehicles.model_id', '=', 'vehicle_models.id')
                      ->select('vehicles.*')
                      ->orderBy('vehicle_models.year', $sortDirection);
                break;
                
            case 'battery':
            case 'battery_capacity':
                // Sort by model battery capacity
                $query->leftJoin('vehicle_models', 'vehicles.model_id', '=', 'vehicle_models.id')
                      ->select('vehicles.*')
                      ->orderBy('vehicle_models.battery_capacity', $sortDirection);
                break;
                
            default:
                // Direct column sorting
                if (in_array($sortBy, $directSortColumns)) {
                    $query->orderBy('vehicles.' . $sortBy, $sortDirection);
                } else {
                    $query->orderBy('vehicles.id', 'desc');
                }
                break;
        }

        $perPage = $request->input('perPage', 15);

        return $query->paginate($perPage);
    }
}

