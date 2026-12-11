<?php

namespace App\Http\Requests\V1\Trip;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWaypointRequest extends FormRequest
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
            'trip_id' => ['required', 'integer', Rule::exists('trips', 'id')->where('member_id', $this->user()->id)],
            'station_id' => 'nullable|integer|exists:stations,id',
            'ocpi_location_id' => ['bail', 'nullable', 'uuid', 'prohibits:station_id',
                Rule::exists('ocpi_catalog_objects', 'id')->where('kind', 'locations')],
            'sequence_order' => 'required|integer|min:1|max:20',
            'name' => 'required|string|max:255',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ];
    }
}
