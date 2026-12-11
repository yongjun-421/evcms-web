<?php

namespace App\Http\Requests\Admin\Notification;

use App\Models\Notification;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class UpdateTemplateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Only Super Admins (and root) can update notification templates.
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
            'type' => 'sometimes|in:automated',
            'priority' => 'sometimes|in:high,medium,low',
            'data' => 'sometimes|array',
            'data.title' => 'required_with:data|string|max:100',
            'data.body' => 'required_with:data|string|max:500',
            'data.action' => 'nullable|array',
            'data.action.type' => 'required_with:data.action|in:navigate,url',
            'data.action.screen' => 'required_if:data.action.type,navigate|string',
            'data.action.url' => 'required_if:data.action.type,url|url',
            'status' => 'sometimes|in:Draft,Scheduled',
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
            // Get the template ID from the route parameter
            $templateId = $this->route('id');
            
            if ($templateId) {
                $template = Notification::find($templateId);
                
                // Check if template exists
                if (!$template) {
                    $validator->errors()->add(
                        'id',
                        'The specified template does not exist.'
                    );
                    return;
                }
                
                // Ensure the notification is actually a template (type = automated)
                if ($template->type !== 'automated') {
                    $validator->errors()->add(
                        'type',
                        'The specified notification is not an automated template.'
                    );
                }
                
                // Ensure type remains automated if being updated
                if ($this->has('type') && $this->input('type') !== 'automated') {
                    $validator->errors()->add(
                        'type',
                        'Template type must remain "automated". Cannot change template type.'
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
            'type.in' => 'The template type must be "automated".',
            'priority.in' => 'The template priority must be one of: high, medium, or low.',
            'data.array' => 'The template data must be an array.',
            'data.title.required_with' => 'The template title is required when updating template data.',
            'data.title.string' => 'The template title must be a string.',
            'data.title.max' => 'The template title must not exceed 100 characters.',
            'data.body.required_with' => 'The template body is required when updating template data.',
            'data.body.string' => 'The template body must be a string.',
            'data.body.max' => 'The template body must not exceed 500 characters.',
            'data.action.array' => 'The template action must be an array.',
            'data.action.type.required_with' => 'The action type is required when an action is provided.',
            'data.action.type.in' => 'The action type must be either "navigate" or "url".',
            'data.action.screen.required_if' => 'The screen parameter is required when action type is "navigate".',
            'data.action.screen.string' => 'The screen parameter must be a string.',
            'data.action.url.required_if' => 'The URL parameter is required when action type is "url".',
            'data.action.url.url' => 'The URL parameter must be a valid URL.',
            'status.in' => 'The template status must be either "Draft" or "Scheduled".',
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
            'data.title' => 'template title',
            'data.body' => 'template body',
            'data.action.type' => 'action type',
            'data.action.screen' => 'screen',
            'data.action.url' => 'URL',
        ];
    }
}
