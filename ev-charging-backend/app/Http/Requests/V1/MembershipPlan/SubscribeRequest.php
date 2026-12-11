<?php

namespace App\Http\Requests\V1\MembershipPlan;

use Illuminate\Foundation\Http\FormRequest;

class SubscribeRequest extends FormRequest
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
    
            'membership_plan_id' => 'required|exists:membership_plans,id',
            'payment_method'     => 'required|string|in:wallet,card',
            'card_id'            => 'required_if:payment_method,card|nullable|integer|exists:payment_cards,id',


        ];
    }
}
