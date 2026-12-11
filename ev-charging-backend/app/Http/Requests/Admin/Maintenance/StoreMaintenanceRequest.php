<?php

namespace App\Http\Requests\Admin\Maintenance;

use Illuminate\Foundation\Http\FormRequest;
use Carbon\Carbon;

/**
 * Form Request for creating a new maintenance record
 */
class StoreMaintenanceRequest extends FormRequest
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
            'charger_id' => 'required|integer|exists:chargers,id',
            'performed_by' => 'required|string|max:50',
            'repair_type' => 'required|string|max:50',
            'description' => 'required|string|max:100',
            'cost' => 'required|numeric|min:0|max:99999999.99',
            'status' => 'nullable|in:scheduled,in-progress,completed,overdue',
            'start_date' => [
                'required',
                'date',
                'after_or_equal:today',
            ],
            'end_date' => [
                'required',
                'date',
                'after_or_equal:start_date',
            ],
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
            'charger_id.required' => 'Charger ID is required',
            'charger_id.exists' => 'The selected charger does not exist',
            'performed_by.required' => 'Technician name is required',
            'repair_type.required' => 'Repair type is required',
            'description.required' => 'Description is required',
            'cost.required' => 'Cost is required',
            'cost.numeric' => 'Cost must be a number',
            'cost.min' => 'Cost cannot be negative',
            'start_date.required' => 'Start date is required',
            'start_date.after_or_equal' => 'Start date cannot be in the past',
            'end_date.required' => 'End date is required',
            'end_date.after_or_equal' => 'End date must be on or after start date',
            'end_time.after_or_equal' => 'End time must be on or after start time',
            'attachments.*.file' => 'Each attachment must be a valid file',
            'attachments.*.mimes' => 'Attachments must be PDF, JPG, PNG, DOC, or DOCX files',
            'attachments.*.max' => 'Each attachment must not exceed 10MB',
        ];
    }

    /**
     * Configure the validator instance.
     *
     * @param  \Illuminate\Validation\Validator  $validator
     * @return void
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            // Additional validation for scheduled maintenance dates
            if ($this->status === 'scheduled') {
                $startDate = Carbon::parse($this->start_date);
                $today = Carbon::today();
                
                // Scheduled maintenance should be in the future
                if ($startDate->isBefore($today)) {
                    $validator->errors()->add('start_date', 'Scheduled maintenance must have a future start date');
                }
            }
        });
    }
}
