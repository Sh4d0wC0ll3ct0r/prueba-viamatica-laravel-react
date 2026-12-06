<?php

namespace App\Services;

use App\Enums\EventoAcceso;
use App\Models\Usuario;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Indicadores calculados en el servidor con agregaciones SQL (COUNT ... FILTER),
 * una consulta por bloque en lugar de cargar filas en PHP.
 */
class ServicioIndicadores
{
    /** @return array<string, mixed> */
    public function dashboard(int $dias = 7): array
    {
        $desde = now()->subDays($dias - 1)->startOfDay();
        $idle = now()->subMinutes(config('gestion.session.idle_minutes'));
        $fallidos = EventoAcceso::fallidos();
        $placeholders = implode(',', array_fill(0, count($fallidos), '?'));

        $cuentas = DB::selectOne(<<<'SQL'
            SELECT COUNT(*) FILTER (WHERE deleted_at IS NULL)                        AS total,
                   COUNT(*) FILTER (WHERE deleted_at IS NULL AND status = 'ACTIVO')    AS activas,
                   COUNT(*) FILTER (WHERE deleted_at IS NULL AND status = 'BLOQUEADO') AS bloqueadas,
                   COUNT(*) FILTER (WHERE deleted_at IS NULL AND status = 'INACTIVO')  AS inactivas,
                   COUNT(*) FILTER (WHERE deleted_at IS NOT NULL)                      AS eliminadas
              FROM usuarios
        SQL);

        $sesiones = DB::selectOne(<<<'SQL'
            SELECT COUNT(*) FILTER (WHERE fecha_cierre IS NULL AND expira_en > now() AND ultima_actividad > ?) AS activas,
                   COUNT(*) FILTER (WHERE fecha_ingreso >= ?)                                                  AS iniciadas_periodo,
                   COUNT(*) FILTER (WHERE fecha_ingreso >= ? AND motivo_cierre = 'EXPIRADA')                   AS expiradas_periodo,
                   COUNT(*) FILTER (WHERE fecha_ingreso >= ? AND motivo_cierre = 'REVOCADA')                   AS revocadas_periodo
              FROM sesiones
             WHERE fecha_cierre IS NULL OR fecha_ingreso >= ?
        SQL, [$idle, $desde, $desde, $desde, $desde]);

        $intentos = DB::selectOne(<<<SQL
            SELECT COUNT(*) FILTER (WHERE evento IN ({$placeholders}))           AS fallidos_periodo,
                   COUNT(*) FILTER (WHERE evento = ?)                            AS exitosos_periodo,
                   COUNT(*) FILTER (WHERE evento = ?)                            AS bloqueos_periodo,
                   COUNT(*) FILTER (WHERE evento IN ({$placeholders}) AND created_at >= ?) AS fallidos_hoy
              FROM auditoria_accesos
             WHERE created_at >= ?
        SQL, [...$fallidos, EventoAcceso::LoginExitoso->value, EventoAcceso::CuentaBloqueada->value, ...$fallidos, now()->startOfDay(), $desde]);

        // Serie diaria completa (dias sin eventos = 0) con generate_series + LEFT JOIN.
        $serie = DB::select(<<<SQL
            SELECT to_char(d.dia, 'YYYY-MM-DD') AS fecha,
                   COUNT(a.id) FILTER (WHERE a.evento = ?)                  AS exitosos,
                   COUNT(a.id) FILTER (WHERE a.evento IN ({$placeholders})) AS fallidos
              FROM generate_series(?::date, CURRENT_DATE, interval '1 day') AS d(dia)
              LEFT JOIN auditoria_accesos a
                     ON a.created_at >= d.dia AND a.created_at < d.dia + interval '1 day'
             GROUP BY d.dia
             ORDER BY d.dia
        SQL, [EventoAcceso::LoginExitoso->value, ...$fallidos, $desde->toDateString()]);

        $top = DB::select(<<<SQL
            SELECT u.id_usuario, u.user_name, u.status, COUNT(*) AS fallidos
              FROM auditoria_accesos a
              JOIN usuarios u ON u.id_usuario = a.id_usuario
             WHERE a.created_at >= ? AND a.evento IN ({$placeholders})
             GROUP BY u.id_usuario, u.user_name, u.status
             ORDER BY fallidos DESC, u.user_name
             LIMIT 5
        SQL, [$desde, ...$fallidos]);

        $int = fn ($o) => array_map('intval', (array) $o);

        return [
            'periodo_dias' => $dias,
            'desde' => $desde->toIso8601String(),
            'cuentas' => $int($cuentas),
            'sesiones' => $int($sesiones),
            'intentos' => $int($intentos),
            'serie_diaria' => array_map(fn ($r) => ['fecha' => $r->fecha, 'exitosos' => (int) $r->exitosos, 'fallidos' => (int) $r->fallidos], $serie),
            'top_fallidos' => array_map(fn ($r) => ['id' => (int) $r->id_usuario, 'user_name' => $r->user_name, 'status' => $r->status, 'fallidos' => (int) $r->fallidos], $top),
        ];
    }

    /** Datos para la vista de bienvenida del usuario autenticado. */
    public function bienvenida(Usuario $usuario, int $idSesionActual): array
    {
        $ultimaSesion = DB::selectOne(<<<'SQL'
            SELECT fecha_ingreso, fecha_cierre, motivo_cierre, ip
              FROM sesiones
             WHERE id_usuario = ? AND id_sesion <> ?
             ORDER BY fecha_ingreso DESC
             LIMIT 1
        SQL, [$usuario->id_usuario, $idSesionActual]);

        $actual = DB::selectOne('SELECT fecha_ingreso, expira_en, intentos_fallidos_previos FROM sesiones WHERE id_sesion = ?', [$idSesionActual]);

        $fallidos = EventoAcceso::fallidos();
        $placeholders = implode(',', array_fill(0, count($fallidos), '?'));
        // Usa el indice (id_usuario, evento, created_at): ver docs/evidencias/explain.md
        $intentos = DB::selectOne(<<<SQL
            SELECT COUNT(*) AS total_30_dias, MAX(created_at) AS ultimo
              FROM auditoria_accesos
             WHERE id_usuario = ? AND evento IN ({$placeholders}) AND created_at >= ?
        SQL, [$usuario->id_usuario, ...$fallidos, now()->subDays(30)]);

        $iso = fn ($v) => $v ? Carbon::parse($v)->toIso8601String() : null;

        return [
            'sesion_actual' => [
                'fecha_ingreso' => $iso($actual?->fecha_ingreso),
                'expira_en' => $iso($actual?->expira_en),
            ],
            'ultima_sesion' => $ultimaSesion ? [
                'fecha_ingreso' => $iso($ultimaSesion->fecha_ingreso),
                'fecha_cierre' => $iso($ultimaSesion->fecha_cierre),
                'motivo_cierre' => $ultimaSesion->motivo_cierre,
                'ip' => $ultimaSesion->ip,
            ] : null,
            'intentos_fallidos' => [
                'antes_de_este_ingreso' => (int) ($actual?->intentos_fallidos_previos ?? 0),
                'ultimos_30_dias' => (int) $intentos->total_30_dias,
                'ultimo_intento_fallido' => $iso($intentos->ultimo),
            ],
        ];
    }
}
