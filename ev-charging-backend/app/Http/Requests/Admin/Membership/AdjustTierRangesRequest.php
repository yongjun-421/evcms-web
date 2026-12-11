<?php

namespace App\Http\Requests\Admin\Membership;

use Illuminate\Foundation\Http\FormRequest;

class AdjustTierRangesRequest extends FormRequest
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
            'tiers' => 'required|array',

            // --- Rules for each object inside the 'tiers' array ---
            'tiers.*.id' => 'required|integer|exists:membership_tiers,id',
            'tiers.*.start_point' => 'required|integer|min:0',
            'tiers.*.end_point' => 'nullable|integer',
        ];
    }
}
