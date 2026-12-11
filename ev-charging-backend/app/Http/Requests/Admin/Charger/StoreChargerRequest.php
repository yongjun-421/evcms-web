<?php

namespace App\Http\Requests\Admin\Charger;

use App\Models\Charger;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

/**
 * Form Request for creating a new charger
 * 
 * NOTE: Charger creation through the frontend admin panel is disabled.
 * Chargers are automatically created when physical devices connect via OCPP protocol.
 */
class StoreChargerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * 
     * Always returns false to prevent charger creation through the frontend.
     */
    public function authorize(): bool
    {
        // Log unauthorized creation attempt
        Log::warning('Unauthorized charger creation attempt', [
            'admin_id' => $this->user()?->id ?? 'unauthenticated',
            'ip_address' => $this->ip(),
            'timestamp' => now(),
            'request_data' => $this->all(),
        ]);

        return false;
    }

    /**
     * Handle a failed authorization attempt.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    protected function failedAuthorization(): void
    {
        throw new \Illuminate\Auth\Access\AuthorizationException(
            'Charger creation is not allowed through the admin panel. Chargers are automatically created when physical devices connect via OCPP protocol.'
        );
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'station_id' => 'nullable|exists:stations,id',
            'connector_type' => 'required|string|max:255',
            'power_output' => 'required|numeric|min:0',
            'fee' => 'required|numeric|min:0',
            'endpoint' => 'nullable|string|max:255',
            'charge_point_id' => 'nullable|string|max:255|unique:chargers,charge_point_id',
            'model' => 'nullable|string|max:255',
            'vendor' => 'nullable|string|max:255',
            'firmware_version' => 'nullable|string|max:255',
            'operational_status' => [
                'nullable',
                'string',
                Rule::in([
                    Charger::OPERATIONAL_STATUS_OPERATIONAL,
                    Charger::OPERATIONAL_STATUS_UNDER_MAINTENANCE,
                    Charger::OPERATIONAL_STATUS_NOT_OPERATIONAL,
                ]),
            ],
            'status' => [
                'nullable',
                'string',
                Rule::in([
                    Charger::STATUS_AVAILABLE,
                    Charger::STATUS_OCCUPIED,
                    Charger::STATUS_UNAVAILABLE,
                    Charger::STATUS_RESERVED,
                    Charger::STATUS_UNKNOWN,
                    Charger::STATUS_FAULTED,
                    Charger::STATUS_MAINTENANCE,
                    Charger::STATUS_OFFLINE,
                ]),
            ],
        ];
    }

    /**
     * Get custom error messages for validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'station_id.exists' => 'The selected station does not exist',
            'connector_type.required' => 'Connector type is required',
            'power_output.required' => 'Power output is required',
            'power_output.numeric' => 'Power output must be a number',
            'power_output.min' => 'Power output must be at least 0',
            'fee.required' => 'Fee is required',
            'fee.numeric' => 'Fee must be a number',
            'fee.min' => 'Fee must be at least 0',
            'charge_point_id.unique' => 'A charger with this charge point ID already exists',
            'operational_status.in' => 'Invalid operational status',
            'status.in' => 'Invalid status',
        ];
    }
}
