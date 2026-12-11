<?php

namespace App\Http\Requests\Admin\Maintenance;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form Request for updating an existing maintenance record
 */
class UpdateMaintenanceRequest extends FormRequest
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
            'charger_id' => 'sometimes|integer|exists:chargers,id',
            'performed_by' => 'sometimes|string|max:50',
            'repair_type' => 'sometimes|string|max:50',
            'description' => 'sometimes|string|max:100',
            'cost' => 'sometimes|numeric|min:0|max:99999999.99',
            'status' => 'sometimes|in:scheduled,in-progress,completed,overdue',
            'start_date' => 'sometimes|date',
            'end_date' => 'sometimes|date|after_or_equal:start_date',
            'start_time' => 'nullable|date',
            'end_time' => 'nullable|date|after_or_equal:start_time',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|mimes:pdf,jpg,jpeg,png,doc,docx|max:10240', // 10MB max per file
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
            'cost.numeric' => 'Cost must be a number',
            'cost.min' => 'Cost cannot be negative',
            'end_date.after_or_equal' => 'End date must be on or after start date',
            'end_time.after_or_equal' => 'End time must be on or after start time',
            'attachments.*.file' => 'Each attachment must be a valid file',
            'attachments.*.mimes' => 'Attachments must be PDF, JPG, PNG, DOC, or DOCX files',
            'attachments.*.max' => 'Each attachment must not exceed 10MB',
        ];
    }
}
