<?php

namespace App\Http\Requests\V1\Trip;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTripRequest extends FormRequest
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
            'vehicles_id' => ['required', 'integer', Rule::exists('vehicles', 'id')->where('member_id', $this->user()->id)],
            'start_battery_percent' => 'required|numeric|min:0|max:100',
            'end_battery_percent' => 'required|numeric|min:0|max:100',
            'target_battery_percent' => 'sometimes|nullable|numeric|min:0|max:100',
            'estimated_cost' => 'present|nullable|numeric|min:0',
            'total_distance' => 'present|nullable|numeric|min:0',
            'driving_time' => 'present|nullable|numeric|min:0',
            'waypoints' => 'sometimes|required|array|min:2|max:20',
            'waypoints.*.station_id' => 'nullable|integer|exists:stations,id',
            'waypoints.*.ocpi_location_id' => ['bail', 'nullable', 'uuid', 'prohibits:waypoints.*.station_id',
                Rule::exists('ocpi_catalog_objects', 'id')->where('kind', 'locations')],
            'waypoints.*.name' => 'required|string|max:255',
            'waypoints.*.latitude' => 'required|numeric|between:-90,90',
            'waypoints.*.longitude' => 'required|numeric|between:-180,180',
        ];
    }
}
