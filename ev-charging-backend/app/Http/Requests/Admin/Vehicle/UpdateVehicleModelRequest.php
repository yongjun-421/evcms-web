<?php

namespace App\Http\Requests\Admin\Vehicle;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class UpdateVehicleModelRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Get model ID from route - Laravel route model binding converts {vehicleModel} to vehicleModel parameter
        $modelId = $this->route('vehicleModel');
        if ($modelId instanceof \App\Models\VehicleModel) {
            $modelId = $modelId->id;
        } else {
            $modelId = $modelId ?? $this->route('id');
        }

        return [
            'vehicle_brand_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:vehicle_brands,id',
            ],
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                function ($attribute, $value, $fail) use ($modelId) {
                    // Get brand_id and year from request (may be updated or existing)
                    $brandId = $this->input('vehicle_brand_id');
                    $year = $this->input('year');
                    
                    // If brand_id or year not in request, fetch from existing model
                    if (!$brandId || !$year) {
                        $existingModel = DB::table('vehicle_models')->where('id', $modelId)->first();
                        if ($existingModel) {
                            $brandId = $brandId ?? $existingModel->vehicle_brand_id;
                            $year = $year ?? $existingModel->year;
                        }
                    }
                    
                    // Check if another model with same brand, name (case-insensitive), and year already exists
                    $exists = DB::table('vehicle_models')
                        ->where('vehicle_brand_id', $brandId)
                        ->whereRaw('LOWER(name) = LOWER(?)', [$value])
                        ->where('year', $year)
                        ->where('id', '!=', $modelId)
                        ->exists();
                    
                    if ($exists) {
                        $fail('A model with this name and year already exists for the selected brand.');
                    }
                },
            ],
            'year' => [
                'sometimes',
                'required',
                'integer',
                'min:1900',
                'max:' . (date('Y') + 1),
            ],
            'connector_type' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],
            'battery_capacity' => [
                'sometimes',
                'required',
                'numeric',
                'min:0',
                'max:1000',
            ],
            'image' => [
                'nullable',
                'image',
                'mimes:jpeg,png,jpg,gif,webp',
                'max:2048', // 2MB max
            ],
        ];
    }
}

