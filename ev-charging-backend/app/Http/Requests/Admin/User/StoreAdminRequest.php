<?php

namespace App\Http\Requests\Admin\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdminRequest extends FormRequest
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
            'username' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('admins')->whereNull('deleted_at')
            ],
            // Role cannot be 'root'
            'role' => ['required', 'string', Rule::in(['super_admin', 'wl_admin'])],

            // Avatar is optional for create
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:3072'],
        ];
    }
}
