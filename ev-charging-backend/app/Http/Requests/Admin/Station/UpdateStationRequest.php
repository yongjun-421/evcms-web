<?php

namespace App\Http\Requests\Admin\Station;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form Request for updating an existing station
 */
class UpdateStationRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'sometimes|string|max:255',
            'operator' => 'sometimes|string|max:255',
            'address' => 'sometimes|string|max:255',
            'picture' => 'sometimes|image|mimes:jpeg,png,gif,webp|max:5120', // 5MB max
            'operating_hours' => 'sometimes|string|max:255',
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
            'name.string' => 'Station name must be a string',
            'name.max' => 'Station name must not exceed 255 characters',
            'operator.string' => 'Operator name must be a string',
            'operator.max' => 'Operator name must not exceed 255 characters',
            'address.string' => 'Address must be a string',
            'address.max' => 'Address must not exceed 255 characters',
            'picture.image' => 'The file must be an image',
            'picture.mimes' => 'The image must be a JPEG, PNG, GIF, or WebP file',
            'picture.max' => 'The image size must not exceed 5MB',
            'operating_hours.string' => 'Operating hours must be a string',
            'operating_hours.max' => 'Operating hours must not exceed 255 characters',
        ];
    }
}
