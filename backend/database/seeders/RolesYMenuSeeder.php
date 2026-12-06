<?php

namespace Database\Seeders;

use App\Enums\Rol as RolEnum;
use App\Models\Rol;
use App\Models\RolOpcion;
use Illuminate\Database\Seeder;

/** Catalogo de roles y menu dinamico (rol_opciones + rol_rol_opciones). Idempotente. */
class RolesYMenuSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Rol::updateOrCreate(['rol_name' => RolEnum::Administrador->value], ['descripcion' => 'Gestiona usuarios comunes, cargas masivas e indicadores']);
        $usuario = Rol::updateOrCreate(['rol_name' => RolEnum::Usuario->value], ['descripcion' => 'Usuario comun: gestiona solo sus datos']);

        $opciones = [
            // ruta => [nombre, icono, orden, roles]
            '/bienvenida' => ['Bienvenida', 'home', 10, [$admin, $usuario]],
            '/dashboard' => ['Dashboard', 'chart', 20, [$admin]],
            '/usuarios' => ['Usuarios', 'users', 30, [$admin, $usuario]],
            '/carga-masiva' => ['Carga masiva', 'upload', 40, [$admin]],
        ];

        foreach ($opciones as $ruta => [$nombre, $icono, $orden, $roles]) {
            $opcion = RolOpcion::updateOrCreate(['ruta' => $ruta], ['nombre_opcion' => $nombre, 'icono' => $icono, 'orden' => $orden]);
            foreach ($roles as $rol) {
                $rol->opciones()->syncWithoutDetaching([$opcion->id_opcion]);
            }
        }
    }
}
