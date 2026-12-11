<?php

namespace App\Http\Requests\Admin\Profile;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAvatarRequest extends FormRequest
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
            // 'avatar' must match the `name` attribute of your frontend <input type="file"> or the key in API request.
            'avatar' => [
                'required', 
                'image',    // Must be an image file.
                'mimes:jpg,jpeg,png',
                'max:3072', 
            ],
        ];
    }
}
