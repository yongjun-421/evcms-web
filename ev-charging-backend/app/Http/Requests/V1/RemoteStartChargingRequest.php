<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RemoteStartChargingRequest extends FormRequest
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
            'charger_id' => 'required|integer|exists:chargers,id',
            'vehicle_id' => [
                'required',
                'integer',
                Rule::exists('vehicles', 'id')->where('member_id', $this->user()->id),
            ],
            'initial_soc' => 'required|integer|min:0|max:100',
            'target_soc' => 'sometimes|required|integer|gt:initial_soc|lte:100',
            'payment_method' => 'required|string|in:wallet,card',
            'payment_intent_id' => 'required_if:payment_method,card|string|nullable',
            ...\App\Services\ChargingProximity::rules(),
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'charger_id.required' => 'Charger ID is required',
            'charger_id.integer' => 'Charger ID must be an integer',
            'charger_id.exists' => 'The selected charger does not exist',
            'vehicle_id.required' => 'Vehicle ID is required',
            'vehicle_id.integer' => 'Vehicle ID must be an integer',
            'vehicle_id.exists' => 'The selected vehicle is unavailable for this account',
            'initial_soc.required' => 'Initial battery percentage (SOC) is required',
            'initial_soc.integer' => 'Initial SOC must be an integer',
            'initial_soc.min' => 'Initial SOC must be at least 0',
            'initial_soc.max' => 'Initial SOC cannot exceed 100',
            'payment_method.required' => 'Payment method is required.',
            'payment_intent_id.required_if' => 'Payment hold ID is required for card payments.',
        ];
    }
}
