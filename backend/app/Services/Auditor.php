<?php

namespace App\Services;

use App\Enums\EventoAcceso;
use App\Models\Auditoria;
use App\Models\AuditoriaAcceso;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Registro centralizado de auditoria. Nunca persiste secretos:
 * los campos sensibles se eliminan antes de guardar el diff.
 */
class Auditor
{
    private const CAMPOS_SENSIBLES = ['password', 'password_confirmation', 'current_password', 'token', 'token_hash', 'remember_token'];

    public function acceso(EventoAcceso $evento, bool $exito, ?Usuario $usuario = null, ?string $identificador = null, ?string $detalle = null): void
    {
        AuditoriaAcceso::create([
            'id_usuario' => $usuario?->id_usuario,
            'identificador' => $identificador !== null ? Str::limit($identificador, 117) : null,
            'evento' => $evento->value,
            'resultado' => $exito ? 'EXITO' : 'FALLO',
            'ip' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 252),
            'detalle' => $detalle,
        ]);
    }

    /** @param array<string, mixed> $cambios */
    public function accion(string $accion, string $entidad, ?int $entidadId, array $cambios = [], ?Usuario $actor = null): void
    {
        $actor ??= request()->user();

        Auditoria::create([
            'id_actor' => $actor?->id_usuario,
            'accion' => $accion,
            'entidad' => $entidad,
            'entidad_id' => $entidadId,
            'cambios' => $cambios === [] ? null : $this->sanitizar($cambios),
            'ip' => request()->ip(),
        ]);
    }

    /**
     * Diff "antes/despues" de un modelo tras save(), sin secretos.
     *
     * @return array<string, array{antes: mixed, despues: mixed}>
     */
    public function diff(Model $modelo): array
    {
        $cambios = [];
        foreach ($modelo->getChanges() as $campo => $nuevo) {
            if (in_array($campo, ['updated_at'], true)) {
                continue;
            }
            $cambios[$campo] = ['antes' => $modelo->getPrevious()[$campo] ?? null, 'despues' => $nuevo];
        }

        return $cambios;
    }

    private function sanitizar(array $datos): array
    {
        foreach ($datos as $clave => $valor) {
            if (in_array($clave, self::CAMPOS_SENSIBLES, true)) {
                $datos[$clave] = '[REDACTADO]';
            } elseif (is_array($valor)) {
                $datos[$clave] = $this->sanitizar($valor);
            } elseif ($valor instanceof \BackedEnum) {
                $datos[$clave] = $valor->value;
            }
        }

        return $datos;
    }
}
