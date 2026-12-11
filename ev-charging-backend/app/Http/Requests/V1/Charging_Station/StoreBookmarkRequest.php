<?php

namespace App\Http\Requests\V1\Charging_Station;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookmarkRequest extends FormRequest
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
            'station_id' => 'bail|required_without:ocpi_location_id|nullable|integer|prohibits:ocpi_location_id|exists:stations,id',
            'ocpi_location_id' => ['bail', 'required_without:station_id', 'nullable', 'uuid',
                Rule::exists('ocpi_catalog_objects', 'id')->where('kind', 'locations')],
        ];
    }
}
