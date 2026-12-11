<?php


namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChargingSessionRequest extends FormRequest
{

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'charger_id' => 'required|integer|exists:chargers,id',
            'vehicle_id' => [
                'required',
                'integer',
                Rule::exists('vehicles', 'id')->where('member_id', $this->user()->id),
            ],
            'start_battery_percent' => 'required|integer|min:0|max:100',
        ];
    }
}
