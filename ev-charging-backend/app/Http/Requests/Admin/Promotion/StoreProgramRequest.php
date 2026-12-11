<?php

namespace App\Http\Requests\Admin\Promotion;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\Voucher;

class StoreProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => ['required', Rule::in(['active', 'inactive', 'draft'])],

            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',

            // 1. Trigger Conditions
            'condition_type' => ['required', 'string', Rule::in([
                'ON_REGISTRATION',
                'ON_FIRST_CHARGE',
                'ON_X_CHARGES',
                'ON_REFERRED_USER_REGISTRATION',
                'ON_REFERRED_USER_FIRST_CHARGE',
                'ON_X_REGISTRATIONS',
                'ON_X_REFERRAL_CHARGES'
            ])],

            // 2. Conditional Requirements
            // If type requires sessions (charges), this field is required.
            'sessions_required' => [
                'nullable',
                'integer',
                'min:1',
                Rule::requiredIf(fn() => in_array($this->condition_type, ['ON_X_CHARGES', 'ON_X_REFERRAL_CHARGES']))
            ],

            // If type requires users (referrals), this field is required.
            'users_required' => [
                'nullable',
                'integer',
                'min:1',
                Rule::requiredIf(fn() => $this->condition_type === 'ON_X_REGISTRATIONS')
            ],

            // 3. Reward Logic
            'reward_issued_to' => ['required', Rule::in(['target_user', 'referrer', 'both'])],

            'reward_voucher_id' => [
                'required',
                'integer',
                // Ensure voucher exists AND is Automatic AND is Active (logic check)
                function ($attribute, $value, $fail) {
                    $voucher = Voucher::find($value);
                    if (!$voucher) {
                        $fail('The selected voucher does not exist.');
                        return;
                    }
                    if ($voucher->claim_type !== 'Automatic') {
                        $fail('Only "Automatic" vouchers can be used for Programs.');
                    }
                    if ($voucher->status !== 'active') {
                        $fail('The selected voucher is not Active.');
                    }
                },
            ],
        ];
    }
}
