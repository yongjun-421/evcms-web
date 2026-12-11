<?php

namespace App\Http\Requests\Admin\Membership;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTierRequest extends FormRequest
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
        // Get the ID of the tier being updated from the route (e.g., /api/admin/membership-tiers/123)
        $tierId = $this->route('membership_tier');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('membership_tiers')->whereNull('deleted_at')->ignore($tierId), //without check itself
            ],
            'color' => ['required', 'regex:/^#([a-f0-9]{6}|[a-f0-9]{3})$/i'],
            'discount_rate' => 'required|numeric|min:0|max:100.00',
            'description' => 'nullable|string',
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'benefits' => 'nullable|array',
            'benefits.*' => 'required|string|max:255',
        ];
    }
}
