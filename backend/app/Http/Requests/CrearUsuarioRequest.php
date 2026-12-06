<?php

namespace App\Http\Requests;

use App\Models\Usuario;
use App\Rules\PasswordRule;
use App\Rules\UserNameDisponible;
use App\Rules\UserNameRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta de un usuario comun. La persona puede venir anidada (se crea en la misma
 * transaccion) o referenciarse con id_persona si ya existe y no tiene cuenta.
 * Las cuentas de administrador se crean fuera de banda (seeder / comando artisan).
 */
class CrearUsuarioRequest extends FormRequest
{
    /** Autoriza (policy) ANTES de validar: un no-admin recibe 403, no 422. */
    public function authorize(): bool
    {
        return $this->user()->can('create', Usuario::class);
    }

    public function rules(): array
    {
        return [
            'user_name' => ['required', 'string', new UserNameRule, new UserNameDisponible],
            'password' => ['required', 'string', new PasswordRule, 'confirmed'],
            'id_persona' => ['required_without:persona', 'prohibits:persona', 'integer',
                Rule::exists('personas', 'id_persona')->whereNull('deleted_at'),
                Rule::unique('usuarios', 'id_persona')],
            'persona' => ['required_without:id_persona', 'array:nombres,apellidos,identificacion,fecha_nacimiento'],
            ...ReglasPersona::reglas('persona.', parcial: ! $this->has('persona')),
        ];
    }

    public function messages(): array
    {
        return [
            'id_persona.unique' => 'La persona ya tiene una cuenta asociada.',
            'id_persona.required_without' => 'Debe indicar una persona existente o los datos de una nueva persona.',
            'persona.required_without' => 'Debe indicar una persona existente o los datos de una nueva persona.',
        ];
    }

    public function attributes(): array
    {
        return ['user_name' => 'nombre de usuario', 'password' => 'contraseña', 'id_persona' => 'persona'] + ReglasPersona::atributos('persona.');
    }
}
