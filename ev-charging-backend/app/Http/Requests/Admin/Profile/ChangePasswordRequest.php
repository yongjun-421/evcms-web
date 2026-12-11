<?php

namespace App\Http\Requests\Admin\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ChangePasswordRequest extends FormRequest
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
            'current_password' => ['required', 'string', function ($attribute, $value, $fail) {
                // `Hash::check` securely compares the plaintext input ($value) with the hashed password from the database.
                // If they don't match, the `$fail()` callback is invoked, failing the validation with the given message.
                if (! Hash::check($value, $this->user()->password)) {
                    $fail('The provided current password does not match our records.');
                }
            }],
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
