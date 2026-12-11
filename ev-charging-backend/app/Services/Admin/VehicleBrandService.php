<?php

namespace App\Services\Admin;

use App\Models\VehicleBrand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class VehicleBrandService
{
    /**
     * Get a paginated, searchable, filterable, and sortable list of vehicle brands.
     *
     * @param Request $request The request object containing query parameters.
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function listBrands(Request $request)
    {
        $query = VehicleBrand::query()->withCount('models');

        // Search functionality
        if ($request->filled('search')) {
            $searchTerm = $request->input('search');
            $query->where('name', 'ilike', '%' . $searchTerm . '%');
        }

        // Sorting functionality
        $sortableColumns = ['id', 'name', 'created_at', 'updated_at'];
        $sortBy = $request->input('sortBy', 'id');
        $sortDirection = $request->input('sortDirection', 'asc');

        if (in_array($sortBy, $sortableColumns)) {
            $query->orderBy($sortBy, $sortDirection);
        } else {
            $query->orderBy('id', 'asc');
        }

        $perPage = $request->input('perPage', 10);

        return $query->paginate($perPage);
    }

    /**
     * Create a new vehicle brand.
     *
     * @param array $validatedData
     * @param \Illuminate\Http\UploadedFile|null $logoFile
     * @return VehicleBrand
     */
    public function createBrand(array $validatedData, $logoFile = null): VehicleBrand
    {
        // Handle logo file upload if provided
        if ($logoFile) {
            // Store just the path, not the full URL (similar to Admin avatar)
            $validatedData['logo_url'] = $logoFile->store('vehicle-brands/logos', 'public');
        }

        return VehicleBrand::create($validatedData);
    }

    /**
     * Update an existing vehicle brand.
     *
     * @param VehicleBrand $brand
     * @param array $validatedData
     * @param \Illuminate\Http\UploadedFile|null $logoFile
     * @return VehicleBrand
     */
    public function updateBrand(VehicleBrand $brand, array $validatedData, $logoFile = null): VehicleBrand
    {
        // Handle logo file upload if provided
        if ($logoFile) {
            // Delete old logo if exists
            $oldPath = $brand->getRawOriginal('logo_url');
            if ($oldPath) {
                // Handle both path format and URL format for backward compatibility
                // Remove URL parts if it's a full URL
                $pathToDelete = str_replace('/storage/', '', $oldPath);
                $pathToDelete = preg_replace('#^https?://[^/]+/#', '', $pathToDelete); // Remove domain
                
                // If it's already a storage path (like 'vehicle-brands/logos/...'), use it directly
                if (!str_contains($pathToDelete, 'vehicle-brands/logos')) {
                    $pathToDelete = $oldPath; // Use original if not a full path
                }
                
                if (Storage::disk('public')->exists($pathToDelete)) {
                    Storage::disk('public')->delete($pathToDelete);
                }
            }

            // Store just the path, not the full URL (similar to Admin avatar)
            $validatedData['logo_url'] = $logoFile->store('vehicle-brands/logos', 'public');
        }

        // Ensure we have at least the name to update
        if (empty($validatedData)) {
            \Log::error('Empty validated data when updating vehicle brand', [
                'brand_id' => $brand->id
            ]);
            throw new \InvalidArgumentException('No data provided for update');
        }

        // Log the update data for debugging
        \Log::info('Updating vehicle brand', [
            'brand_id' => $brand->id,
            'old_name' => $brand->name,
            'data' => $validatedData,
            'has_logo_file' => !is_null($logoFile)
        ]);

        // Update the brand
        $updated = $brand->update($validatedData);
        
        if (!$updated) {
            \Log::error('Failed to update vehicle brand', [
                'brand_id' => $brand->id,
                'data' => $validatedData
            ]);
            throw new \RuntimeException('Failed to update vehicle brand');
        }

        \Log::info('Vehicle brand updated successfully', [
            'brand_id' => $brand->id,
            'new_name' => $brand->fresh()->name
        ]);

        return $brand->fresh();
    }

    /**
     * Delete a vehicle brand.
     *
     * @param VehicleBrand $brand
     * @return bool
     * @throws ValidationException
     */
    public function deleteBrand(VehicleBrand $brand): bool
    {
        // Check if brand has models
        if ($brand->models()->count() > 0) {
            throw ValidationException::withMessages([
                'brand' => ["Cannot delete '{$brand->name}'. It has associated vehicle models. Please delete the models first."]
            ]);
        }

        // Delete logo file if exists
        if ($brand->logo_url) {
            $logoPath = str_replace('/storage/', '', $brand->logo_url);
            Storage::disk('public')->delete($logoPath);
        }

        return $brand->delete();
    }

    /**
     * Bulk delete vehicle brands.
     *
     * @param array $ids
     * @return void
     * @throws ValidationException
     */
    public function bulkDeleteBrands(array $ids): void
    {
        $brands = VehicleBrand::whereIn('id', $ids)->get();

        foreach ($brands as $brand) {
            $this->deleteBrand($brand);
        }
    }
}

