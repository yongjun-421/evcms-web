<?php

namespace App\Http\Requests\Admin\Membership;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;


class StorePlanRequest extends FormRequest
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
        return [
            // 1. Name: Must be unique, ignoring soft-deleted records.
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('membership_plans')->whereNull('deleted_at'),
            ],

            // 2. Price: Must be a positive number.
            'price' => 'required|numeric|min:0',

            // 3. Duration Logic:
            // 'duration_value' is the number (e.g., 1, 3, 6).
            'duration_value' => 'required|integer|min:1',

            // 'duration_unit' is the type (day, month, year).
            'duration_unit' => ['required', 'string', Rule::in(['day', 'month', 'year'])],

            // 4. Rates & Discounts
            'point_rate' => 'required|numeric|min:0',
            'extra_discount' => 'required|numeric|min:0|max:100',

            // 5. Metadata
            'description' => 'nullable|string',
            'status' => ['required', Rule::in(['active', 'inactive'])],

            // 6. Benefits (Array of strings)
            'plan_benefits' => 'nullable|array',
            'plan_benefits.*' => 'required|string|max:255',
        ];
    }
}
