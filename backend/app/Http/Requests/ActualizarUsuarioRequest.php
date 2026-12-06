<?php

namespace App\Http\Requests;

use App\Enums\EstadoUsuario;
use App\Models\Usuario;
use App\Rules\PasswordRule;
use App\Rules\UserNameDisponible;
use App\Rules\UserNameRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Los campos editables dependen de QUIEN edita (la policy ya decidio SI puede editar):
 *  - Propio usuario: nombres, apellidos, fecha de nacimiento, usuario y contrasena
 *    (esta ultima exige la contrasena actual).
 *  - Administrador sobre un usuario comun: ademas identificacion y estado.
 * Un campo no permitido se rechaza con 422 en lugar de ignorarse en silencio.
 */
class ActualizarUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('usuario'));
    }

    public function rules(): array
    {
        /** @var Usuario $objetivo */
        $objetivo = $this->route('usuario');
        $esPropio = $this->user()->id_usuario === $objetivo->id_usuario;
        $administrativo = $this->user()->can('updateAdministrativo', $objetivo);

        $reglasPersona = ReglasPersona::reglas('persona.', parcial: true, ignorarPersonaId: $objetivo->id_persona);
        if (! $administrativo) {
            $reglasPersona['persona.identificacion'] = ['prohibited'];
        }

        return [
            'user_name' => ['sometimes', 'string', new UserNameRule, new UserNameDisponible($objetivo->id_usuario)],
            'password' => ['sometimes', 'nullable', 'string', new PasswordRule, 'confirmed'],
            'current_password' => $esPropio
                ? ['required_with:password', 'nullable', 'string', 'current_password:api']
                : ['prohibited'],
            'status' => $administrativo
                ? ['sometimes', Rule::in([EstadoUsuario::Activo->value, EstadoUsuario::Inactivo->value])]
                : ['prohibited'],
            'persona' => ['sometimes', 'array:nombres,apellidos,identificacion,fecha_nacimiento'],
            ...$reglasPersona,
        ];
    }

    public function messages(): array
    {
        return [
            'prohibited' => 'No tiene permiso para modificar el campo :attribute.',
            'current_password.current_password' => 'La contraseña actual es incorrecta.',
            'current_password.required_with' => 'Debe ingresar su contraseña actual para cambiarla.',
        ];
    }

    public function attributes(): array
    {
        return [
            'user_name' => 'nombre de usuario', 'password' => 'contraseña',
            'current_password' => 'contraseña actual', 'status' => 'estado',
        ] + ReglasPersona::atributos('persona.');
    }
}
