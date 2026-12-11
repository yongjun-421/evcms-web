<?php

namespace App\Http\Requests\Admin\Vehicle;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class UpdateVehicleBrandRequest extends FormRequest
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
        // Get brand ID from route - Laravel route model binding converts {vehicleBrand} to vehicleBrand parameter
        $brandId = $this->route('vehicleBrand');
        if ($brandId instanceof \App\Models\VehicleBrand) {
            $brandId = $brandId->id;
        } else {
            $brandId = $brandId ?? $this->route('id');
        }

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                function ($attribute, $value, $fail) use ($brandId) {
                    // Case-insensitive unique check, ignoring the current brand
                    $exists = DB::table('vehicle_brands')
                        ->whereRaw('LOWER(name) = LOWER(?)', [$value])
                        ->where('id', '!=', $brandId)
                        ->exists();
                    
                    if ($exists) {
                        $fail('The brand name has already been taken (case-insensitive).');
                    }
                },
            ],
            'logo' => [
                'nullable',
                'image',
                'mimes:jpeg,png,jpg,gif,webp',
                'max:2048', // 2MB max
            ],
        ];
    }
}

