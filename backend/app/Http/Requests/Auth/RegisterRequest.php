<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:191', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30', 'required_without:mobile', 'regex:/^\+?[0-9\s\-().]{7,30}$/'],
            'mobile' => ['nullable', 'string', 'max:30', 'required_without:phone', 'regex:/^\+?[0-9\s\-().]{7,30}$/'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'location' => ['required', 'string', 'max:150'],
            'professional_category_id' => ['required', 'integer', 'exists:job_categories,id'],
        ];
    }
}
