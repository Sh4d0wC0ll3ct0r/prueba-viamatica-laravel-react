<?php

namespace App\Rules;

use App\Models\Usuario;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Unicidad case-insensitive (coincide con el indice usuarios_user_name_uk). */
class UserNameDisponible implements ValidationRule
{
    public function __construct(private readonly ?int $ignorarId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $existe = Usuario::withTrashed()
            ->whereRaw('lower(user_name) = ?', [mb_strtolower((string) $value)])
            ->when($this->ignorarId, fn ($q) => $q->where('id_usuario', '<>', $this->ignorarId))
            ->exists();

        if ($existe) {
            $fail('El nombre de usuario ya está en uso.');
        }
    }
}
