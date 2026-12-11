<?php

namespace App\Http\Requests\Admin\Promotion;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVoucherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $voucherId = $this->route('voucher'); // Get ID from URL

        return [
            'name' => 'required|string|max:255',
            'code' => [
                'required',
                'string',
                'alpha_num',
                'max:50',
                // Ignore current voucher ID during unique check
                Rule::unique('vouchers')->whereNull('deleted_at')->ignore($voucherId)
            ],
            'description' => 'nullable|string',
            'terms' => 'nullable|string',

            'claim_type' => ['required', Rule::in(['Free Claim', 'By Points', 'Automatic'])],
            'points_required' => 'required_if:claim_type,By Points|nullable|integer|min:1',

            'discount_type' => ['required', Rule::in(['fixed', 'percentage'])],
            'discount_value' => 'required|numeric|min:0',
            'min_spend' => 'required|numeric|min:0',
            'discount_cap' => 'nullable|numeric|min:0',

            'total_stock' => 'nullable|integer|min:1',
            'usage_limit_per_user' => 'required|integer|min:1',

            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'valid_days_after_claim' => 'nullable|integer|min:1',

            'status' => ['required', Rule::in(['active', 'inactive', 'draft'])],

            'eligible_tiers' => 'nullable|array',
            'eligible_tiers.*' => 'integer|exists:membership_tiers,id',

            'eligible_plans' => 'nullable|array',
            'eligible_plans.*' => 'integer|exists:membership_plans,id',

            'specific_members' => 'nullable|array',
            'specific_members.*' => 'integer|exists:members,id',
        ];
    }
}
