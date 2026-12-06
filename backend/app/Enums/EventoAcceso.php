<?php

namespace App\Enums;

enum EventoAcceso: string
{
    case LoginExitoso = 'LOGIN_EXITOSO';
    case LoginFallido = 'LOGIN_FALLIDO';
    case LoginCuentaBloqueada = 'LOGIN_CUENTA_BLOQUEADA';
    case LoginCuentaInactiva = 'LOGIN_CUENTA_INACTIVA';
    case LoginSesionActiva = 'LOGIN_SESION_ACTIVA';
    case CuentaBloqueada = 'CUENTA_BLOQUEADA';
    case Logout = 'LOGOUT';
    case SesionExpirada = 'SESION_EXPIRADA';
    case SesionRevocada = 'SESION_REVOCADA';
    case RecuperacionSolicitada = 'RECUPERACION_SOLICITADA';
    case PasswordRestablecida = 'PASSWORD_RESTABLECIDA';

    /** Eventos que cuentan como intento de inicio de sesion fallido. */
    public static function fallidos(): array
    {
        return [
            self::LoginFallido->value,
            self::LoginCuentaBloqueada->value,
            self::LoginCuentaInactiva->value,
        ];
    }
}
