<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string', 'max:128'],
        ];
    }

    public function attributes(): array
    {
        return ['login' => 'correo o usuario', 'password' => 'contraseña'];
    }
}
