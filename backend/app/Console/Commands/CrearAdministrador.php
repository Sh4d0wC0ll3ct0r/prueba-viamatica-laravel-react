<?php

namespace App\Console\Commands;

use App\Enums\Rol;
use App\Rules\IdentificacionRule;
use App\Rules\PasswordRule;
use App\Rules\UserNameDisponible;
use App\Rules\UserNameRule;
use App\Services\ServicioUsuarios;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Las cuentas de administrador se crean fuera de banda (no por la API): reduce la
 * superficie de escalamiento de privilegios.
 */
class CrearAdministrador extends Command
{
    protected $signature = 'usuarios:crear-admin
        {user_name} {--nombres=} {--apellidos=} {--identificacion=} {--nacimiento=}';

    protected $description = 'Crea una cuenta con rol Administrador (la contraseña se solicita de forma oculta)';

    public function handle(ServicioUsuarios $servicio): int
    {
        $datos = [
            'user_name' => $this->argument('user_name'),
            'password' => $this->secret('Contraseña'),
            'nombres' => $this->option('nombres'),
            'apellidos' => $this->option('apellidos'),
            'identificacion' => $this->option('identificacion'),
            'fecha_nacimiento' => $this->option('nacimiento'),
        ];

        $v = Validator::make($datos, [
            'user_name' => ['required', new UserNameRule, new UserNameDisponible],
            'password' => ['required', new PasswordRule],
            'nombres' => ['required', 'string', 'max:60'],
            'apellidos' => ['required', 'string', 'max:60'],
            'identificacion' => ['required', new IdentificacionRule, 'unique:personas,identificacion'],
            'fecha_nacimiento' => ['required', 'date_format:Y-m-d'],
        ]);
        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->error($e);
            }

            return self::FAILURE;
        }

        $u = $servicio->crear([
            'user_name' => $datos['user_name'],
            'password' => $datos['password'],
            'rol' => Rol::Administrador->value,
            'persona' => array_intersect_key($datos, array_flip(['nombres', 'apellidos', 'identificacion', 'fecha_nacimiento'])),
        ]);

        $this->info("Administrador creado: {$u->user_name} <{$u->mail}>");

        return self::SUCCESS;
    }
}
