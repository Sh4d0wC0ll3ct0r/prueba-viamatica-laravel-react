<?php

namespace App\Enums;

enum EstadoUsuario: string
{
    case Activo = 'ACTIVO';
    case Bloqueado = 'BLOQUEADO';
    case Inactivo = 'INACTIVO';
}
