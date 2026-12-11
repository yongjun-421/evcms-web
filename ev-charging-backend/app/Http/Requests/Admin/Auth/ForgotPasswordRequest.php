<?php

namespace App\Http\Requests\Admin\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ForgotPasswordRequest extends FormRequest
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
        // Security rules.
        // - 'email' => [...] : only concerned with the incoming 'email' field.
        // - 'required': The email cannot be empty.
        // - 'email': It must conform to a standard email format (e.g., user@example.com).
        //   If it doesn't, validation will fail.
        return [
            'email' => ['required', 'email'],
        ];
    }
}
