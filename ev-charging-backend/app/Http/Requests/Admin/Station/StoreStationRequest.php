<?php

namespace App\Http\Requests\Admin\Station;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form Request for creating a new station
 * 
 * IMPORTANT: This does NOT include charger validation.
 * Chargers are created automatically by the OCPP server when VCP connects.
 * Admins can later attach existing chargers to the station.
 */
class StoreStationRequest extends FormRequest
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
            'name' => 'required|string|max:255',
            'operator' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'picture' => 'required|image|mimes:jpeg,png,gif,webp|max:5120', // 5MB max
            'operating_hours' => 'required|string|max:255',
            // admin_id is optional - only super admins can specify it, WL admins get their own ID automatically
            'admin_id' => 'nullable|exists:admins,id',
            // NO charger fields - chargers are created by OCPP server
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
            'name.required' => 'Station name is required',
            'operator.required' => 'Operator name is required',
            'address.required' => 'Station address is required',
            'picture.required' => 'Station picture is required',
            'picture.image' => 'The file must be an image',
            'picture.mimes' => 'The image must be a JPEG, PNG, GIF, or WebP file',
            'picture.max' => 'The image size must not exceed 5MB',
            'operating_hours.required' => 'Operating hours are required',
        ];
    }
}
