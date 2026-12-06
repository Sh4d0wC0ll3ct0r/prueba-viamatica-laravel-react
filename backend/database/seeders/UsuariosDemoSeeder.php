<?php

namespace Database\Seeders;

use App\Enums\EstadoUsuario;
use App\Enums\EventoAcceso;
use App\Enums\Rol;
use App\Models\AuditoriaAcceso;
use App\Models\Usuario;
use App\Services\ServicioUsuarios;
use Database\Factories\PersonaFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Datos de prueba. Credenciales SOLO para entorno local (documentadas en el README).
 * Se crean con ServicioUsuarios para ejercitar la generacion real de correos.
 */
class UsuariosDemoSeeder extends Seeder
{
    public const CUENTAS = [
        ['Admin2026', 'Admin#2026', Rol::Administrador, 'Juan Alberto', 'Piguave Loor', '1203574901', '1985-03-12'],
        ['Soporte2026', 'Soporte#2026', Rol::Administrador, 'María Fernanda', 'Zambrano Vera', '0923456781', '1990-07-25'],
        ['Usuario2026', 'Usuario#2026', Rol::Usuario, 'José Andrés', 'Piguave López', '1309876542', '1995-11-02'],
        ['Bloqueado2026', 'Bloqueado#2026', Rol::Usuario, 'Carla Daniela', 'Mendoza Ríos', '0102938475', '1998-01-30'],
    ];

    public function run(ServicioUsuarios $servicio): void
    {
        if (Usuario::withTrashed()->where('user_name', 'Admin2026')->exists()) {
            $this->command?->warn('Datos demo ya presentes; se omite UsuariosDemoSeeder.');

            return;
        }

        foreach (self::CUENTAS as [$user, $pass, $rol, $nombres, $apellidos, $ident, $nacimiento]) {
            $servicio->crear([
                'user_name' => $user,
                'password' => $pass,
                'rol' => $rol->value,
                'persona' => compact('nombres', 'apellidos') + ['identificacion' => $ident, 'fecha_nacimiento' => $nacimiento],
            ]);
        }

        $bloqueado = Usuario::where('user_name', 'Bloqueado2026')->first();
        $bloqueado->status = EstadoUsuario::Bloqueado;
        $bloqueado->failed_attempts = 3;
        $bloqueado->blocked_at = now()->subHour();
        $bloqueado->save();

        // Usuarios comunes adicionales para paginacion/filtros (un solo hash para todos).
        $hash = Hash::make('Demo#2026');
        $faker = fake('es_ES');
        $creados = collect();
        for ($i = 1; $i <= 40; $i++) {
            $creados->push($servicio->crear([
                'user_name' => 'Demo'.str_pad((string) $i, 4, '0', STR_PAD_LEFT).'X',
                'password' => $hash,
                'rol' => Rol::Usuario->value,
                'persona' => [
                    'nombres' => $faker->firstName().' '.$faker->firstName(),
                    'apellidos' => $faker->lastName().' '.$faker->lastName(),
                    'identificacion' => PersonaFactory::identificacionValida(),
                    'fecha_nacimiento' => $faker->dateTimeBetween('-60 years', '-18 years')->format('Y-m-d'),
                ],
            ]));
        }
        $creados->random(4)->each(function (Usuario $u) {
            $u->status = EstadoUsuario::Inactivo;
            $u->save();
        });

        $this->historialAccesos($creados->push($bloqueado));
    }

    /** Historial sintetico de 7 dias para que el dashboard tenga datos. */
    private function historialAccesos($usuarios): void
    {
        $filas = [];
        foreach (range(0, 6) as $d) {
            foreach ($usuarios->random(12) as $u) {
                $fecha = now()->subDays($d)->setTime(rand(7, 20), rand(0, 59));
                $filas[] = ['id_usuario' => $u->id_usuario, 'identificador' => $u->user_name, 'evento' => EventoAcceso::LoginExitoso->value, 'resultado' => 'EXITO', 'ip' => '127.0.0.1', 'created_at' => $fecha];
                if (rand(0, 2) === 0) {
                    $filas[] = ['id_usuario' => $u->id_usuario, 'identificador' => $u->user_name, 'evento' => EventoAcceso::LoginFallido->value, 'resultado' => 'FALLO', 'ip' => '127.0.0.1', 'created_at' => $fecha->copy()->subMinutes(2)];
                }
            }
        }
        AuditoriaAcceso::insert($filas);
    }
}
