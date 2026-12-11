<?php

namespace App\Http\Requests\Admin\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ResetPasswordRequest extends FormRequest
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
            // Validate the three key pieces of information from the frontend.

            //
            'token' => ['required'],

            'email' => ['required', 'email'],

            // Validate the new password, enforcing the strong password policy.
            'password' => [
                'required',
                'confirmed',      // Ensure password matches the 'password_confirmation' field.
                Password::min(8)  // Enforce a minimum length of 8 characters.
                    ->mixedCase() // Require both uppercase and lowercase letters.
                    ->numbers()   // Require at least one number.
                    ->symbols(),  // Require at least one special symbol.
            ],
        ];
    }
}
