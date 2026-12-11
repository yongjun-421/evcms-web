<?php

namespace App\Services\Admin;

use App\Models\VehicleModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class VehicleModelService
{
    /**
     * Get a paginated, searchable, filterable, and sortable list of vehicle models.
     *
     * @param Request $request The request object containing query parameters.
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function listModels(Request $request)
    {
        $query = VehicleModel::query()->with('brand');

        // Search functionality
        if ($request->filled('search')) {
            $searchTerm = $request->input('search');
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'ilike', '%' . $searchTerm . '%')
                  ->orWhere('connector_type', 'ilike', '%' . $searchTerm . '%')
                  ->orWhereHas('brand', function ($brandQuery) use ($searchTerm) {
                      $brandQuery->where('name', 'ilike', '%' . $searchTerm . '%');
                  });
            });
        }

        // Filter by brand
        if ($request->filled('brand_id')) {
            $query->where('vehicle_brand_id', $request->input('brand_id'));
        }

        // Filter by year
        if ($request->filled('year')) {
            $query->where('year', $request->input('year'));
        }

        // Sorting functionality
        $sortableColumns = ['id', 'name', 'year', 'battery_capacity', 'connector_type', 'created_at'];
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
     * Create a new vehicle model.
     *
     * @param array $validatedData
     * @param \Illuminate\Http\UploadedFile|null $imageFile
     * @return VehicleModel
     */
    public function createModel(array $validatedData, $imageFile = null): VehicleModel
    {
        // Handle image file upload if provided
        if ($imageFile) {
            // Store just the path, not the full URL (similar to VehicleBrand)
            $validatedData['image_url'] = $imageFile->store('vehicle-models/images', 'public');
        }

        return VehicleModel::create($validatedData);
    }

    /**
     * Update an existing vehicle model.
     *
     * @param VehicleModel $model
     * @param array $validatedData
     * @param \Illuminate\Http\UploadedFile|null $imageFile
     * @return VehicleModel
     */
    public function updateModel(VehicleModel $model, array $validatedData, $imageFile = null): VehicleModel
    {
        // Handle image file upload if provided
        if ($imageFile) {
            // Delete old image if exists
            $oldPath = $model->getRawOriginal('image_url');
            if ($oldPath) {
                // Handle both path format and URL format for backward compatibility
                // Remove URL parts if it's a full URL
                $pathToDelete = str_replace('/storage/', '', $oldPath);
                $pathToDelete = preg_replace('#^https?://[^/]+/#', '', $pathToDelete); // Remove domain
                
                // If it's already a storage path (like 'vehicle-models/images/...'), use it directly
                if (!str_contains($pathToDelete, 'vehicle-models/images')) {
                    $pathToDelete = $oldPath; // Use original if not a full path
                }
                
                if (Storage::disk('public')->exists($pathToDelete)) {
                    Storage::disk('public')->delete($pathToDelete);
                }
            }

            // Store just the path, not the full URL (similar to VehicleBrand)
            $validatedData['image_url'] = $imageFile->store('vehicle-models/images', 'public');
        }

        $model->update($validatedData);

        return $model->fresh(['brand']);
    }

    /**
     * Delete a vehicle model.
     *
     * @param VehicleModel $model
     * @return bool
     * @throws ValidationException
     */
    public function deleteModel(VehicleModel $model): bool
    {
        // Check if model has associated vehicles
        if ($model->vehicles()->count() > 0) {
            throw ValidationException::withMessages([
                'model' => ["Cannot delete '{$model->name}'. It has associated vehicles. Please delete the vehicles first."]
            ]);
        }

        // Delete image file if exists
        if ($model->image_url) {
            $imagePath = str_replace('/storage/', '', $model->image_url);
            Storage::disk('public')->delete($imagePath);
        }

        return $model->delete();
    }

    /**
     * Bulk delete vehicle models.
     *
     * @param array $ids
     * @return void
     * @throws ValidationException
     */
    public function bulkDeleteModels(array $ids): void
    {
        $models = VehicleModel::whereIn('id', $ids)->get();

        foreach ($models as $model) {
            $this->deleteModel($model);
        }
    }
}

