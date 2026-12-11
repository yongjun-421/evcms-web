<?php

namespace App\Http\Requests\Admin\Maintenance;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form Request for filtering maintenance records
 */
class IndexMaintenanceRequest extends FormRequest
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
            'charger_id' => 'nullable|integer|exists:chargers,id',
            'station_id' => 'nullable|integer|exists:stations,id',
            'status' => 'nullable|in:scheduled,in-progress,completed,overdue',
            'repair_type' => 'nullable|string|max:50',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'per_page' => 'nullable|integer|min:1|max:100',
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
            'charger_id.exists' => 'The selected charger does not exist',
            'station_id.exists' => 'The selected station does not exist',
            'status.in' => 'Invalid status value',
            'end_date.after_or_equal' => 'End date must be on or after start date',
            'per_page.min' => 'Per page must be at least 1',
            'per_page.max' => 'Per page cannot exceed 100',
        ];
    }
}
