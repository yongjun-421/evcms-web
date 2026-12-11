<?php

namespace App\Http\Requests\Admin\AuditLog;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class IndexAuditLogRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Only root and super_admin can view audit logs.
     */
    public function authorize(): bool
    {
        return Gate::allows('is-root-or-super-admin');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'admin_id' => 'nullable|integer|exists:admins,id',
            'action' => 'nullable|in:created,updated,deleted,http_request',
            'entity_type' => 'nullable|string|max:100',
            'http_method' => 'nullable|in:GET,POST,PUT,PATCH,DELETE',
            'endpoint_path' => 'nullable|string|max:255',
            'status_code' => 'nullable|integer|min:100|max:599',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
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
            'admin_id.integer' => 'The admin ID must be an integer.',
            'admin_id.exists' => 'The specified admin does not exist.',
            'action.in' => 'The action must be one of: created, updated, deleted, or http_request.',
            'entity_type.string' => 'The entity type must be a string.',
            'entity_type.max' => 'The entity type must not exceed 100 characters.',
            'http_method.in' => 'The HTTP method must be one of: GET, POST, PUT, PATCH, or DELETE.',
            'endpoint_path.string' => 'The endpoint path must be a string.',
            'endpoint_path.max' => 'The endpoint path must not exceed 255 characters.',
            'status_code.integer' => 'The status code must be an integer.',
            'status_code.min' => 'The status code must be at least 100.',
            'status_code.max' => 'The status code must not exceed 599.',
            'date_from.date' => 'The start date must be a valid date.',
            'date_to.date' => 'The end date must be a valid date.',
            'date_to.after_or_equal' => 'The end date must be equal to or after the start date.',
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
            'admin_id' => 'admin ID',
            'entity_type' => 'entity type',
            'http_method' => 'HTTP method',
            'endpoint_path' => 'endpoint path',
            'status_code' => 'status code',
            'date_from' => 'start date',
            'date_to' => 'end date',
            'per_page' => 'items per page',
        ];
    }
}
