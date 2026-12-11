<?php

namespace App\Http\Requests\Admin\Vehicle;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class StoreVehicleModelRequest extends FormRequest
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
        return [
            'vehicle_brand_id' => [
                'required',
                'integer',
                'exists:vehicle_brands,id',
            ],
            'name' => [
                'required',
                'string',
                'max:255',
                function ($attribute, $value, $fail) {
                    $brandId = $this->input('vehicle_brand_id');
                    $year = $this->input('year');
                    
                    // Check if model with same brand, name (case-insensitive), and year already exists
                    $exists = DB::table('vehicle_models')
                        ->where('vehicle_brand_id', $brandId)
                        ->whereRaw('LOWER(name) = LOWER(?)', [$value])
                        ->where('year', $year)
                        ->exists();
                    
                    if ($exists) {
                        $fail('A model with this name and year already exists for the selected brand.');
                    }
                },
            ],
            'year' => [
                'required',
                'integer',
                'min:1900',
                'max:' . (date('Y') + 1),
            ],
            'connector_type' => [
                'required',
                'string',
                'max:255',
            ],
            'battery_capacity' => [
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

