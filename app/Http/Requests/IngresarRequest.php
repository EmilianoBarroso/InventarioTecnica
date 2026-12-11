<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IngresarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Ingresá tu correo electrónico.',
            'email.email' => 'Revisá el correo: tiene que ser algo como nombre@hospital.uncu.edu.ar.',
            'password.required' => 'Ingresá tu contraseña.',
            'password.string' => 'Ingresá tu contraseña.',
        ];
    }
}
