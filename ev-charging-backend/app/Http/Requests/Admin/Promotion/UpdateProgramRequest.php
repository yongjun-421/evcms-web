<?php

namespace App\Http\Requests\Admin\Promotion;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\Voucher;

class UpdateProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $program = $this->route('program'); // Get model instance

        // Check if program has existing trackers (participants)
        // If yes, lock down the logic fields.
        $hasParticipants = $program->trackers()->exists();

        return [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => ['required', Rule::in(['active', 'inactive', 'draft'])],
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',

            // LOGIC LOCK: If participants exist, condition_type cannot change.
            'condition_type' => [
                'required',
                'string',
                function ($attribute, $value, $fail) use ($program, $hasParticipants) {
                    if ($hasParticipants && $value !== $program->condition_type) {
                        $fail('Cannot change Trigger Condition because this program already has participants. Please create a new program instead.');
                    }
                }
            ],

            // LOGIC LOCK: Thresholds
            'sessions_required' => [
                'nullable',
                'integer',
                'min:1',
                Rule::requiredIf(fn() => in_array($this->condition_type, ['ON_X_CHARGES', 'ON_X_REFERRAL_CHARGES'])),
                function ($attribute, $value, $fail) use ($program, $hasParticipants) {
                    // Assuming $program->sessions_required might be null, cast to int for comparison or use loose check
                    if ($hasParticipants && $value != $program->sessions_required) {
                        $fail('Cannot change required count because this program already has participants.');
                    }
                }
            ],

            'users_required' => [
                'nullable',
                'integer',
                'min:1',
                Rule::requiredIf(fn() => $this->condition_type === 'ON_X_REGISTRATIONS'),
                function ($attribute, $value, $fail) use ($program, $hasParticipants) {
                    if ($hasParticipants && $value != $program->users_required) {
                        $fail('Cannot change required count because this program already has participants.');
                    }
                }
            ],

            'reward_issued_to' => ['required', Rule::in(['target_user', 'referrer', 'both'])],

            'reward_voucher_id' => [
                'required',
                'integer',
                function ($attribute, $value, $fail) {
                    $voucher = Voucher::find($value);

                    if (!$voucher) {
                        $fail('The selected voucher does not exist.');
                        return;
                    }

                    // Rule: Program vouchers must be 'Automatic' type.
                    if ($voucher->claim_type !== 'Automatic') {
                        $fail('Only "Automatic" vouchers can be used for Programs.');
                    }

                    // Rule: Voucher must be active to be linked (Safety check).
                    if ($voucher->status !== 'active') {
                        $fail('The selected voucher is not Active. Please activate it first.');
                    }
                },
            ],
        ];
    }
}
