<?php

namespace App\Enums;

/** Nombres de rol sembrados en la tabla roles (rol_name). */
enum Rol: string
{
    case Administrador = 'Administrador';
    case Usuario = 'Usuario';
}
