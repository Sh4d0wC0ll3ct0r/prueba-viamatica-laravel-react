<?php

namespace Database\Factories;

use App\Enums\EstadoUsuario;
use App\Models\Persona;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * Fabrica para pruebas. El correo de produccion lo genera fn_generar_mail via
 * ServicioUsuarios; aqui se usa uno sintetico unico para no acoplar las pruebas.
 *
 * @extends Factory<Usuario>
 */
class UsuarioFactory extends Factory
{
    protected $model = Usuario::class;

    public const PASSWORD = 'Clave#2026';

    private static ?string $hash = null;

    public function definition(): array
    {
        return [
            'user_name' => 'U'.fake()->unique()->numerify('######').'x',
            'password' => self::$hash ??= Hash::make(self::PASSWORD),
            'mail' => 'usr'.fake()->unique()->lexify('????????').'@mail.com',
            'id_persona' => Persona::factory(),
        ];
    }

    public function bloqueado(): static
    {
        return $this->afterCreating(function (Usuario $u) {
            $u->status = EstadoUsuario::Bloqueado;
            $u->failed_attempts = 3;
            $u->blocked_at = now();
            $u->save();
        });
    }
}
