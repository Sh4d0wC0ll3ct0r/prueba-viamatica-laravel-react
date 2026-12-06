<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** 8-20 caracteres alfanumericos, al menos una mayuscula y un numero. */
class UserNameRule implements ValidationRule
{
    public const PATTERN = '/^(?=.*[A-Z])(?=.*\d)[A-Za-z0-9]{8,20}$/';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match(self::PATTERN, $value)) {
            $fail('El nombre de usuario debe tener entre 8 y 20 caracteres alfanuméricos, con al menos una letra mayúscula y un número.');
        }
    }
}
