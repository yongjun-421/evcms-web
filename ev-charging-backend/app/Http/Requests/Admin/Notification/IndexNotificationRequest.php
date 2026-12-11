<?php

namespace App\Http\Requests\Admin\Notification;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class IndexNotificationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Only Super Admins (and root) can view notifications.
     */
    public function authorize(): bool
    {
        return Gate::allows('is-super-admin');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => 'nullable|string|max:255',
            'status' => 'nullable|in:Draft,Scheduled,Sent',
            'type' => 'nullable|in:manual,promotional,automated,personal',
            'priority' => 'nullable|in:high,medium,low',
            'role' => 'nullable|string|max:50',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'sort_by' => 'nullable|in:created_at,scheduled_at,priority,status,type',
            'sort_order' => 'nullable|in:asc,desc',
            'per_page' => 'nullable|integer|min:10|max:100',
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
            'search.string' => 'The search term must be a string.',
            'search.max' => 'The search term must not exceed 255 characters.',
            'status.in' => 'The status must be one of: Draft, Scheduled, or Sent.',
            'type.in' => 'The notification type must be one of: manual, promotional, automated, or personal.',
            'priority.in' => 'The priority must be one of: high, medium, or low.',
            'role.string' => 'The role must be a string.',
            'role.max' => 'The role must not exceed 50 characters.',
            'date_from.date' => 'The start date must be a valid date.',
            'date_to.date' => 'The end date must be a valid date.',
            'date_to.after_or_equal' => 'The end date must be equal to or after the start date.',
            'sort_by.in' => 'The sort field must be one of: created_at, scheduled_at, priority, status, or type.',
            'sort_order.in' => 'The sort order must be either "asc" or "desc".',
            'per_page.integer' => 'The per page value must be an integer.',
            'per_page.min' => 'The per page value must be at least 10.',
            'per_page.max' => 'The per page value must not exceed 100.',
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
            'date_from' => 'start date',
            'date_to' => 'end date',
            'sort_by' => 'sort field',
            'sort_order' => 'sort order',
            'per_page' => 'items per page',
        ];
    }
}
