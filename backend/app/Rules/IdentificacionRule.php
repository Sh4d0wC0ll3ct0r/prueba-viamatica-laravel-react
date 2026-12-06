<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Exactamente 10 digitos y sin cuatro digitos iguales consecutivos. */
class IdentificacionRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = is_int($value) ? (string) $value : $value;

        if (! is_string($value) || ! preg_match('/^\d{10}$/', $value)) {
            $fail('La identificación debe tener exactamente 10 dígitos numéricos.');

            return;
        }

        if (preg_match('/(\d)\1{3}/', $value)) {
            $fail('La identificación no puede contener cuatro dígitos iguales consecutivos.');
        }
    }
}
