<?php

namespace App\Http\Requests\Admin\Promotion;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVoucherRequest extends FormRequest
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
            // --- Basic Info ---
            'name' => 'required|string|max:255',
            'code' => [
                'required',
                'string',
                'alpha_num', // Only letters and numbers
                'max:50',
                Rule::unique('vouchers')->whereNull('deleted_at') // Unique among non-deleted vouchers
            ],
            'description' => 'nullable|string',
            'terms' => 'nullable|string',

            // --- Claim Logic ---
            // Must be one of the defined types.
            'claim_type' => ['required', Rule::in(['Free Claim', 'By Points', 'Automatic'])],

            // Points are required only if claim type is 'By Points'.
            'points_required' => [
                'required_if:claim_type,By Points',
                'nullable',
                'integer',
                'min:1'
            ],

            // --- Discount Settings ---
            'discount_type' => ['required', Rule::in(['fixed', 'percentage'])],
            'discount_value' => 'required|numeric|min:0',
            'min_spend' => 'required|numeric|min:0',

            // Cap is relevant mostly for percentage discounts.
            'discount_cap' => 'nullable|numeric|min:0',

            // --- Availability ---
            // If total_stock is provided (not null), it must be an integer > 0.
            // If null, it implies unlimited.
            'total_stock' => 'nullable|integer|min:1',
            'usage_limit_per_user' => 'required|integer|min:1',

            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date', // End date must be after start date
            'valid_days_after_claim' => 'nullable|integer|min:1',

            'status' => ['required', Rule::in(['active', 'inactive', 'draft'])],

            // --- Targeting (Arrays of IDs) ---
            // These fields are optional arrays.
            // Validate that if provided, the IDs exist in their respective tables.

            // Validate array of Tier IDs
            'eligible_tiers' => 'nullable|array',
            'eligible_tiers.*' => 'integer|exists:membership_tiers,id',

            // Validate array of Plan IDs
            'eligible_plans' => 'nullable|array',
            'eligible_plans.*' => 'integer|exists:membership_plans,id',

            // Validate array of Member IDs (Specific Users)
            'specific_members' => 'nullable|array',
            'specific_members.*' => 'integer|exists:members,id',
        ];
    }
}
