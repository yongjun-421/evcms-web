<?php

namespace App\Http\Requests\V1\Reservation;

use Illuminate\Foundation\Http\FormRequest;

class StoreReservationRequest extends FormRequest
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
            'charger_id' => 'required|integer',
            'date'       => 'required|date_format:Y-m-d',
            'start_time' => 'required|date_format:H:i', // e.g., "14:00"
            'end_time'   => 'required|date_format:H:i|after:start_time',
        ];
    }
}
