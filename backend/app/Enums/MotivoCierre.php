<?php

namespace App\Enums;

enum MotivoCierre: string
{
    case Logout = 'LOGOUT';
    case Expirada = 'EXPIRADA';
    case Revocada = 'REVOCADA';
}
