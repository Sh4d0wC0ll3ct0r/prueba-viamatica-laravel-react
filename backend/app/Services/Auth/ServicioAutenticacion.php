<?php

namespace App\Services\Auth;

use App\Enums\EstadoUsuario;
use App\Enums\EventoAcceso;
use App\Enums\MotivoCierre;
use App\Exceptions\AccountInactiveException;
use App\Exceptions\AccountLockedException;
use App\Exceptions\ActiveSessionException;
use App\Exceptions\InvalidCredentialsException;
use App\Models\Sesion;
use App\Models\Usuario;
use App\Services\Auditor;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Caso de uso "iniciar / cerrar sesion".
 *
 * Reglas:
 *  - Login por correo o nombre de usuario (case-insensitive).
 *  - Mismo mensaje y tiempo de respuesta para usuario inexistente o clave incorrecta (anti-enumeracion).
 *  - Bloqueo al N-esimo intento fallido consecutivo (config gestion.max_failed_attempts).
 *  - Una sola sesion abierta por usuario, incluso ante logins simultaneos:
 *      1) SELECT ... FOR UPDATE sobre la fila del usuario serializa los logins concurrentes;
 *      2) el indice unico parcial sesiones_una_abierta_uk lo garantiza a nivel de motor.
 */
class ServicioAutenticacion
{
    public function __construct(
        private readonly GestorSesiones $sesiones,
        private readonly Auditor $auditor,
    ) {}

    /**
     * @return array{token: string, sesion: Sesion, usuario: Usuario}
     */
    public function login(string $identificador, string $password, Request $request): array
    {
        $identificador = trim($identificador);
        $usuario = $this->buscarPorIdentificador($identificador);

        // Hash::check se ejecuta SIEMPRE (con un hash ficticio si no hay usuario) para
        // que el tiempo de respuesta no revele si la cuenta existe.
        $passwordValida = Hash::check($password, $usuario?->password ?? $this->hashFicticio());

        if (! $usuario) {
            $this->auditor->acceso(EventoAcceso::LoginFallido, false, null, $identificador, 'Usuario inexistente');
            throw new InvalidCredentialsException;
        }

        // El estado se decide dentro de una transaccion con la fila bloqueada; las excepciones
        // se lanzan DESPUES del commit para no perder el incremento de intentos fallidos.
        try {
            $resultado = $this->transaccionLogin($usuario, $passwordValida, $request);
        } catch (UniqueConstraintViolationException) {
            // Red de seguridad: el indice unico parcial detecto una segunda sesion abierta.
            $resultado = ['estado' => 'sesion_activa'];
        }

        return match ($resultado['estado']) {
            'ok' => $this->exito($resultado, $identificador),
            'fallo' => $this->fallo($usuario, $identificador, $resultado['intentos'] ?? null),
            'bloqueada_ahora' => $this->bloqueadaAhora($usuario, $identificador),
            'bloqueada' => $this->rechazo($usuario, $identificador, EventoAcceso::LoginCuentaBloqueada, new AccountLockedException),
            'inactiva' => $this->rechazo($usuario, $identificador, EventoAcceso::LoginCuentaInactiva, new AccountInactiveException),
            'sesion_activa' => $this->rechazo($usuario, $identificador, EventoAcceso::LoginSesionActiva, new ActiveSessionException),
        };
    }

    /** @return array<string, mixed> */
    private function transaccionLogin(Usuario $usuario, bool $passwordValida, Request $request): array
    {
        return DB::transaction(function () use ($usuario, $passwordValida, $request) {
            /** @var Usuario $u */
            $u = Usuario::whereKey($usuario->id_usuario)->lockForUpdate()->firstOrFail();

            if (! $passwordValida) {
                if ($u->status !== EstadoUsuario::Activo) {
                    return ['estado' => 'fallo'];
                }
                $u->failed_attempts++;
                $bloquear = $u->failed_attempts >= config('gestion.max_failed_attempts');
                if ($bloquear) {
                    $u->status = EstadoUsuario::Bloqueado;
                    $u->blocked_at = now();
                }
                $u->save();

                return ['estado' => $bloquear ? 'bloqueada_ahora' : 'fallo', 'intentos' => $u->failed_attempts];
            }

            if ($u->status === EstadoUsuario::Bloqueado) {
                return ['estado' => 'bloqueada'];
            }
            if ($u->status === EstadoUsuario::Inactivo) {
                return ['estado' => 'inactiva'];
            }

            // Libera sesiones vencidas que siguen marcadas como abiertas.
            $this->cerrarVencidasDe($u);

            if (Sesion::abiertas()->where('id_usuario', $u->id_usuario)->exists()) {
                return ['estado' => 'sesion_activa'];
            }

            $intentosPrevios = $u->failed_attempts;
            [$sesion, $token] = $this->sesiones->abrir($u, $request, $intentosPrevios);

            $u->failed_attempts = 0;
            $u->session_active = true;
            $u->last_login_at = now();
            $u->save();

            return ['estado' => 'ok', 'token' => $token, 'sesion' => $sesion, 'usuario' => $u];
        });
    }

    public function logout(Sesion $sesion): void
    {
        $this->sesiones->cerrar($sesion, MotivoCierre::Logout);
    }

    private function buscarPorIdentificador(string $identificador): ?Usuario
    {
        if ($identificador === '' || mb_strlen($identificador) > 120) {
            return null;
        }
        $valor = mb_strtolower($identificador);
        $columna = str_contains($valor, '@') ? 'mail' : 'user_name';

        // Coincide con los indices unicos funcionales lower(mail) / lower(user_name).
        return Usuario::whereRaw("lower({$columna}) = ?", [$valor])->first();
    }

    private function cerrarVencidasDe(Usuario $u): void
    {
        $this->sesiones->cerrarVencidas($u->id_usuario);
    }

    private function exito(array $resultado, string $identificador): array
    {
        $this->auditor->acceso(EventoAcceso::LoginExitoso, true, $resultado['usuario'], $identificador);
        $resultado['usuario']->load(['persona', 'roles']);

        return [
            'token' => $resultado['token'],
            'sesion' => $resultado['sesion'],
            'usuario' => $resultado['usuario'],
        ];
    }

    private function fallo(Usuario $usuario, string $identificador, ?int $intentos): never
    {
        $detalle = $intentos !== null ? "Intento fallido consecutivo #{$intentos}" : 'Clave incorrecta en cuenta no activa';
        $this->auditor->acceso(EventoAcceso::LoginFallido, false, $usuario, $identificador, $detalle);
        throw new InvalidCredentialsException;
    }

    private function bloqueadaAhora(Usuario $usuario, string $identificador): never
    {
        $this->auditor->acceso(EventoAcceso::LoginFallido, false, $usuario, $identificador, 'Intento fallido que alcanza el limite');
        $this->auditor->acceso(EventoAcceso::CuentaBloqueada, true, $usuario, $identificador, 'Bloqueo automatico por intentos fallidos');
        $this->auditor->accion('BLOQUEO_AUTOMATICO', 'usuarios', $usuario->id_usuario, ['status' => ['antes' => 'ACTIVO', 'despues' => 'BLOQUEADO']], $usuario);
        // Mismo mensaje generico: no revelamos el bloqueo a quien no conoce la clave.
        throw new InvalidCredentialsException;
    }

    private function rechazo(Usuario $usuario, string $identificador, EventoAcceso $evento, \Throwable $e): never
    {
        $this->auditor->acceso($evento, false, $usuario, $identificador);
        throw $e;
    }

    private function hashFicticio(): string
    {
        // Se calcula una sola vez con el costo configurado, asi Hash::check tarda lo mismo.
        return Cache::rememberForever('auth:hash-ficticio', fn () => Hash::make(Str::random(32)));
    }
}
