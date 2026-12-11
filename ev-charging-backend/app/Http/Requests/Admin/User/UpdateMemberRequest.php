<?php

namespace App\Http\Requests\Admin\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMemberRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Authorization is handled by middleware or policies.
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        // Retrieve the member ID from the route parameter (e.g., /api/admin/users/members/{member})
        $memberId = $this->route('member');

        return [
            // --- Basic Profile Validation ---
            'full_name' => 'required|string|max:255',

            // Ensure email is unique but ignore the current member's record.
            'email' => [
                'required',
                'email',
                Rule::unique('members', 'email')->whereNull('deleted_at')->ignore($memberId)
            ],

            'phone_no' => 'required|string|max:20',

            'status' => ['required', Rule::in(['active', 'inactive'])],

            // --- Membership Tier Validation ---
            // Admins can manually change a member's tier.
            // The system must ensure the selected tier exists.
            'membership_tier_id' => [
                'required',
                'integer',
                Rule::exists('membership_tiers', 'id')->whereNull('deleted_at')
            ],

            // --- Membership Plan Validation ---
            // Admins can manually assign or change a plan.
            'membership_plan_id' => [
                'nullable',
                'integer',
                Rule::exists('membership_plans', 'id')->whereNull('deleted_at')
            ],

            // If a plan is selected, start_date is usually required.
            // 'required_with' means: if membership_plan_id is present and not null, this field is required.
            'start_date' => 'required_with:membership_plan_id|nullable|date',

            // End date must be after start date.
            'end_date' => 'required_with:membership_plan_id|nullable|date|after:start_date',

            // --- Points Validation ---
            // Admins can manually adjust points.
            'accumulated_points' => 'required|integer|min:0',

            // Available points cannot exceed accumulated points.
            // This maintains logical consistency in the wallet.
            'available_points' => 'required|integer|min:0|lte:accumulated_points',
        ];
    }
}
