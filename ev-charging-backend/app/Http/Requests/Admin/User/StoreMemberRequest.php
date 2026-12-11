<?php

namespace App\Http\Requests\Admin\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMemberRequest extends FormRequest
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
     */
    public function rules(): array
    {
        return [
            'full_name' => 'required|string|max:255',

            // Unique Check: Ensure email is not taken by another member
            'email' => [
                'required',
                'email',
                Rule::unique('members', 'email')->whereNull('deleted_at')
            ],

            'phone_no' => 'required|string|max:20',

            // Foreign Key Check: Ensure the selected tier actually exists in the database
            'membership_tier_id' => [
                'required',
                'integer',
                Rule::exists('membership_tiers', 'id')->whereNull('deleted_at')
            ],

            'membership_plan_id' => [
                'nullable',
                'integer',
                Rule::exists('membership_plans', 'id')->whereNull('deleted_at')
            ],
            
            'accumulated_points' => 'required|integer|min:0',
            'available_points' => 'required|integer|min:0|lte:accumulated_points', // Available cannot be more than Accumulated

            'status' => ['required', Rule::in(['active', 'inactive'])],

            'start_date' => [
                'nullable',
                'required_with:membership_plan_id',
                'date_format:Y-m-d'
            ],
            'end_date' => [
                'nullable',
                'required_with:membership_plan_id',
                'date_format:Y-m-d',
                'after_or_equal:start_date'
            ],

            'referrer_id' => [
                'nullable',
                'integer',
                Rule::exists('members', 'id')->whereNull('deleted_at')
            ],
        ];
    }
}
