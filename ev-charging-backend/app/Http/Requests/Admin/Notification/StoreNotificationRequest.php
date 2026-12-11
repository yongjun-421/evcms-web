<?php

namespace App\Http\Requests\Admin\Notification;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreNotificationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Only Super Admins (and root) can create notifications.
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
            'type' => 'required|in:manual,promotional,automated,personal',
            'priority' => 'required|in:high,medium,low',
            'data' => 'required|array',
            'data.title' => 'required|string|max:100',
            'data.body' => 'required|string|max:500',
            'data.action' => 'nullable|array',
            'data.action.type' => 'required_with:data.action|in:navigate,url',
            'data.action.screen' => 'required_if:data.action.type,navigate|string',
            'data.action.url' => 'required_if:data.action.type,url|url',
            'roles' => 'required|array|min:1',
            'roles.*' => 'required|string',
            'scheduled_at' => 'nullable|date|after:now',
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
            'type.required' => 'The notification type is required.',
            'type.in' => 'The notification type must be one of: manual, promotional, automated, or personal.',
            'priority.required' => 'The notification priority is required.',
            'priority.in' => 'The notification priority must be one of: high, medium, or low.',
            'data.required' => 'The notification data is required.',
            'data.array' => 'The notification data must be an array.',
            'data.title.required' => 'The notification title is required.',
            'data.title.string' => 'The notification title must be a string.',
            'data.title.max' => 'The notification title must not exceed 100 characters.',
            'data.body.required' => 'The notification body is required.',
            'data.body.string' => 'The notification body must be a string.',
            'data.body.max' => 'The notification body must not exceed 500 characters.',
            'data.action.array' => 'The notification action must be an array.',
            'data.action.type.required_with' => 'The action type is required when an action is provided.',
            'data.action.type.in' => 'The action type must be either "navigate" or "url".',
            'data.action.screen.required_if' => 'The screen parameter is required when action type is "navigate".',
            'data.action.screen.string' => 'The screen parameter must be a string.',
            'data.action.url.required_if' => 'The URL parameter is required when action type is "url".',
            'data.action.url.url' => 'The URL parameter must be a valid URL.',
            'roles.required' => 'At least one target role must be selected.',
            'roles.array' => 'The roles must be provided as an array.',
            'roles.min' => 'At least one target role must be selected.',
            'roles.*.required' => 'Each role must have a value.',
            'roles.*.string' => 'Each role must be a string.',
            'scheduled_at.date' => 'The scheduled time must be a valid date.',
            'scheduled_at.after' => 'The scheduled time must be in the future.',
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
            'data.title' => 'notification title',
            'data.body' => 'notification body',
            'data.action.type' => 'action type',
            'data.action.screen' => 'screen',
            'data.action.url' => 'URL',
            'scheduled_at' => 'scheduled time',
        ];
    }
}
