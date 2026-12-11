<?php

namespace App\Http\Requests\Admin\Membership;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Get the ID of the plan being updated from the route URL.
        $planId = $this->route('membership_plan');

        return [
            // 1. Name: Unique check must ignore the current plan's ID.
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('membership_plans')->whereNull('deleted_at')->ignore($planId),
            ],

            'price' => 'required|numeric|min:0',

            'duration_value' => 'required|integer|min:1',
            'duration_unit' => ['required', 'string', Rule::in(['day', 'month', 'year'])],

            'point_rate' => 'required|numeric|min:0',
            'extra_discount' => 'required|numeric|min:0|max:100',

            'description' => 'nullable|string',
            'status' => ['required', Rule::in(['active', 'inactive'])],

            'plan_benefits' => 'nullable|array',
            'plan_benefits.*' => 'required|string|max:255',
        ];
    }
}
