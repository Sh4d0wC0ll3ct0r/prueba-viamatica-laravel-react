<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Minimo 8 caracteres, al menos una mayuscula y un caracter especial, sin espacios.
 * Maximo 64: bcrypt solo considera los primeros 72 bytes.
 */
class PasswordRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('La contraseña es inválida.');

            return;
        }

        $errores = [];
        if (mb_strlen($value) < 8 || mb_strlen($value) > 64) {
            $errores[] = 'tener entre 8 y 64 caracteres';
        }
        if (! preg_match('/[A-Z]/', $value)) {
            $errores[] = 'incluir al menos una letra mayúscula';
        }
        if (! preg_match('/[^A-Za-z0-9\s]/u', $value)) {
            $errores[] = 'incluir al menos un carácter especial';
        }
        if (preg_match('/\s/u', $value)) {
            $errores[] = 'no contener espacios';
        }

        if ($errores !== []) {
            $fail('La contraseña debe '.implode(', ', $errores).'.');
        }
    }
}
