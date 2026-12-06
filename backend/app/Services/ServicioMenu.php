<?php

namespace App\Services;

use App\Models\RolOpcion;
use App\Models\Usuario;
use Illuminate\Support\Collection;

/** Menu dinamico: opciones (rol_opciones) asociadas a cualquiera de los roles del usuario. */
class ServicioMenu
{
    /** @return Collection<int, RolOpcion> */
    public function paraUsuario(Usuario $usuario): Collection
    {
        // Una sola consulta con JOIN; DISTINCT por si dos roles comparten una opcion.
        return RolOpcion::query()
            ->select('rol_opciones.id_opcion', 'rol_opciones.nombre_opcion', 'rol_opciones.ruta', 'rol_opciones.icono', 'rol_opciones.orden')
            ->join('rol_rol_opciones', 'rol_rol_opciones.id_opcion', '=', 'rol_opciones.id_opcion')
            ->join('rol_usuarios', 'rol_usuarios.id_rol', '=', 'rol_rol_opciones.id_rol')
            ->where('rol_usuarios.id_usuario', $usuario->id_usuario)
            ->distinct()
            ->orderBy('rol_opciones.orden')
            ->get();
    }
}
