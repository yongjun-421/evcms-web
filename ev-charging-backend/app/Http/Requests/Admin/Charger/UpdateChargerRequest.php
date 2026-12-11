<?php

namespace App\Http\Requests\Admin\Charger;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form Request for updating an existing charger
 * 
 * NOTE: Only the 'fee' field can be modified through the frontend admin panel.
 * Other charger properties are managed by the system (OCPP protocol, maintenance services, etc.).
 */
class UpdateChargerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Authorization is handled by middleware
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     * 
     * Supports two operations:
     * 1. Updating fee: requires 'fee' field
     * 2. Attaching/detaching from station: requires 'station_id' field (can be null)
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // If station_id is present in the request, we're attaching/detaching
        // Otherwise, we're updating the fee
        if ($this->has('station_id')) {
            return [
                'station_id' => 'nullable|exists:stations,id',
            ];
        }

        return [
            'fee' => 'required|numeric|min:0',
        ];
    }

    /**
     * Get custom error messages for validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fee.required' => 'The fee field is required',
            'fee.numeric' => 'The fee must be a number',
            'fee.min' => 'The fee must be at least 0',
            'station_id.exists' => 'The selected station does not exist',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'fee' => 'fee',
        ];
    }

    /**
     * Get the validated data from the request.
     * 
     * Returns only the validated fields based on the operation:
     * - If station_id is present: returns station_id
     * - Otherwise: returns fee
     *
     * @param  array|int|string|null  $key
     * @param  mixed  $default
     * @return mixed
     */
    public function validated($key = null, $default = null)
    {
        $validated = parent::validated($key, $default);
        
        // If getting all validated data, return only the relevant field
        if ($key === null && is_array($validated)) {
            if (array_key_exists('station_id', $validated)) {
                return ['station_id' => $validated['station_id']];
            }
            return ['fee' => $validated['fee'] ?? null];
        }
        
        return $validated;
    }
}
