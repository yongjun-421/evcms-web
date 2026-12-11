<?php 

namespace App\Http\Requests\V1\Auth;
use Illuminate\Foundation\Http\FormRequest;


class LoginRequest extends FormRequest {
        public function authorize(): bool
    {
        //login can be access for any user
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
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ];
    }
}


?>