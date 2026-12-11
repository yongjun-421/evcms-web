<?php

namespace App\Http\Requests\Admin\Maintenance;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form Request for filtering maintenance calendar view
 */
class CalendarMaintenanceRequest extends FormRequest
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
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'station_id' => 'nullable|integer|exists:stations,id',
            'charger_id' => 'nullable|integer|exists:chargers,id',
            'status' => 'nullable|in:scheduled,in-progress,completed,overdue',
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
            'start_date.required' => 'Start date is required for calendar view',
            'end_date.required' => 'End date is required for calendar view',
            'end_date.after_or_equal' => 'End date must be on or after start date',
            'station_id.exists' => 'The selected station does not exist',
            'charger_id.exists' => 'The selected charger does not exist',
            'status.in' => 'Invalid status value',
        ];
    }
}
