<?php

namespace App\Services\Auth;

use App\Enums\EventoAcceso;
use App\Enums\MotivoCierre;
use App\Exceptions\SessionExpiredException;
use App\Exceptions\SessionRevokedException;
use App\Models\Sesion;
use App\Models\Usuario;
use App\Services\Auditor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Ciclo de vida de las sesiones: emision de token opaco, resolucion por peticion,
 * expiracion (inactividad y absoluta) y revocacion.
 *
 * El token se entrega una sola vez al cliente; en BD solo se guarda su SHA-256,
 * por lo que una fuga de la tabla no permite suplantar sesiones.
 */
class GestorSesiones
{
    public function __construct(private readonly Auditor $auditor) {}

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Crea la sesion. Debe ejecutarse dentro de la transaccion del login, con la fila del
     * usuario bloqueada (SELECT ... FOR UPDATE).
     *
     * @return array{0: Sesion, 1: string} sesion y token en claro
     */
    public function abrir(Usuario $usuario, Request $request, int $intentosPrevios): array
    {
        $token = Str::random(64);
        $ahora = now();

        $sesion = Sesion::create([
            'id_usuario' => $usuario->id_usuario,
            'token_hash' => self::hash($token),
            'fecha_ingreso' => $ahora,
            'ultima_actividad' => $ahora,
            'expira_en' => $ahora->copy()->addMinutes(config('gestion.session.absolute_minutes')),
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 252),
            'intentos_fallidos_previos' => $intentosPrevios,
        ]);

        return [$sesion, $token];
    }

    /**
     * Resuelve el usuario a partir del token Bearer. Lo invoca el guard "sesion".
     *
     * @throws SessionExpiredException|SessionRevokedException
     */
    public function resolver(Request $request): ?Usuario
    {
        $token = $request->bearerToken();
        if (! $token || strlen($token) > 128) {
            return null;
        }

        $sesion = Sesion::query()
            ->with(['usuario' => fn ($q) => $q->withTrashed()->with('roles')])
            ->where('token_hash', self::hash($token))
            ->first();

        if (! $sesion || ! $sesion->usuario) {
            return null;
        }

        if ($sesion->fecha_cierre !== null) {
            match ($sesion->motivo_cierre) {
                MotivoCierre::Expirada => throw new SessionExpiredException,
                MotivoCierre::Revocada => throw new SessionRevokedException,
                default => null,
            };

            return null;
        }

        if ($sesion->estaVencida()) {
            $this->cerrar($sesion, MotivoCierre::Expirada);
            throw new SessionExpiredException;
        }

        $usuario = $sesion->usuario;
        if ($usuario->trashed() || ! $usuario->isActive()) {
            $this->cerrar($sesion, MotivoCierre::Revocada);
            throw new SessionRevokedException;
        }

        // Persistir actividad como maximo una vez por intervalo: evita un UPDATE por peticion.
        if ($sesion->ultima_actividad->diffInSeconds(now()) >= config('gestion.session.touch_interval_seconds')) {
            Sesion::whereKey($sesion->id_sesion)->update(['ultima_actividad' => now()]);
        }

        $request->attributes->set('sesion', $sesion);

        return $usuario;
    }

    /** Cierra una sesion concreta de forma idempotente. */
    public function cerrar(Sesion $sesion, MotivoCierre $motivo): bool
    {
        $cerrada = DB::transaction(function () use ($sesion, $motivo) {
            $filas = Sesion::whereKey($sesion->id_sesion)
                ->whereNull('fecha_cierre')
                ->update(['fecha_cierre' => now(), 'motivo_cierre' => $motivo->value]);

            if ($filas > 0) {
                Usuario::withTrashed()->whereKey($sesion->id_usuario)->update(['session_active' => false]);
            }

            return $filas > 0;
        });

        if ($cerrada) {
            $evento = match ($motivo) {
                MotivoCierre::Logout => EventoAcceso::Logout,
                MotivoCierre::Expirada => EventoAcceso::SesionExpirada,
                MotivoCierre::Revocada => EventoAcceso::SesionRevocada,
            };
            $this->auditor->acceso($evento, true, $sesion->usuario ?? Usuario::withTrashed()->find($sesion->id_usuario));
        }

        return $cerrada;
    }

    /** Revoca todas las sesiones abiertas del usuario (admin, cambio de clave, baja). */
    public function revocarTodas(Usuario $usuario): int
    {
        $revocadas = 0;
        Sesion::abiertas()->where('id_usuario', $usuario->id_usuario)->get()
            ->each(function (Sesion $s) use ($usuario, &$revocadas) {
                $s->setRelation('usuario', $usuario);
                $revocadas += (int) $this->cerrar($s, MotivoCierre::Revocada);
            });

        return $revocadas;
    }

    /**
     * Cierra en bloque las sesiones vencidas (tarea programada y antes de cada login).
     * Devuelve cuantas se cerraron.
     */
    public function cerrarVencidas(?int $idUsuario = null): int
    {
        return DB::transaction(function () use ($idUsuario) {
            $ids = Sesion::vencidas()
                ->when($idUsuario, fn ($q) => $q->where('id_usuario', $idUsuario))
                ->pluck('id_usuario', 'id_sesion');

            if ($ids->isEmpty()) {
                return 0;
            }

            Sesion::whereIn('id_sesion', $ids->keys())->whereNull('fecha_cierre')
                ->update(['fecha_cierre' => now(), 'motivo_cierre' => MotivoCierre::Expirada->value]);
            Usuario::withTrashed()->whereIn('id_usuario', $ids->values()->unique())->update(['session_active' => false]);

            Usuario::withTrashed()->whereIn('id_usuario', $ids->values()->unique())->get()
                ->each(fn (Usuario $u) => $this->auditor->acceso(EventoAcceso::SesionExpirada, true, $u, detalle: 'Cierre por vencimiento'));

            return $ids->count();
        });
    }
}
