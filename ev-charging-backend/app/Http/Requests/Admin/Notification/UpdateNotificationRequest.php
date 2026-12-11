<?php

namespace App\Http\Requests\Admin\Notification;

use App\Models\Notification;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class UpdateNotificationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Only Super Admins (and root) can update notifications.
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
            'type' => 'sometimes|in:manual,promotional,automated,personal',
            'priority' => 'sometimes|in:high,medium,low',
            'data' => 'sometimes|array',
            'data.title' => 'required_with:data|string|max:100',
            'data.body' => 'required_with:data|string|max:500',
            'data.action' => 'nullable|array',
            'data.action.type' => 'required_with:data.action|in:navigate,url',
            'data.action.screen' => 'required_if:data.action.type,navigate|string',
            'data.action.url' => 'required_if:data.action.type,url|url',
            'roles' => 'sometimes|array|min:1',
            'roles.*' => 'required|string',
            'scheduled_at' => 'nullable|date|after:now',
        ];
    }

    /**
     * Configure the validator instance.
     *
     * @param \Illuminate\Validation\Validator $validator
     * @return void
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            // Get the notification ID from the route parameter
            $notificationId = $this->route('id');
            
            if ($notificationId) {
                $notification = Notification::find($notificationId);
                
                // Check if notification exists and is not sent
                if ($notification && $notification->status === 'Sent') {
                    $validator->errors()->add(
                        'status',
                        'Cannot modify sent notifications. Only Draft or Scheduled notifications can be edited.'
                    );
                }
            }
        });
    }

    /**
     * Get custom error messages for validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.in' => 'The notification type must be one of: manual, promotional, automated, or personal.',
            'priority.in' => 'The notification priority must be one of: high, medium, or low.',
            'data.array' => 'The notification data must be an array.',
            'data.title.required_with' => 'The notification title is required when updating notification data.',
            'data.title.string' => 'The notification title must be a string.',
            'data.title.max' => 'The notification title must not exceed 100 characters.',
            'data.body.required_with' => 'The notification body is required when updating notification data.',
            'data.body.string' => 'The notification body must be a string.',
            'data.body.max' => 'The notification body must not exceed 500 characters.',
            'data.action.array' => 'The notification action must be an array.',
            'data.action.type.required_with' => 'The action type is required when an action is provided.',
            'data.action.type.in' => 'The action type must be either "navigate" or "url".',
            'data.action.screen.required_if' => 'The screen parameter is required when action type is "navigate".',
            'data.action.screen.string' => 'The screen parameter must be a string.',
            'data.action.url.required_if' => 'The URL parameter is required when action type is "url".',
            'data.action.url.url' => 'The URL parameter must be a valid URL.',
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
