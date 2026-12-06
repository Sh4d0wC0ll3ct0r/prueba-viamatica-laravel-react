<?php

namespace App\Http\Resources;

use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Contrato publico del usuario. Nunca expone password ni hashes.
 * "permisos" se calcula con la policy en el servidor para que el frontend
 * muestre u oculte acciones sin duplicar reglas (el servidor las vuelve a validar).
 *
 * @mixin Usuario
 */
class UsuarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $actor = $request->user();

        return [
            'id' => $this->id_usuario,
            'user_name' => $this->user_name,
            'mail' => $this->mail,
            'status' => $this->status,
            'session_active' => $this->session_active,
            'failed_attempts' => $this->failed_attempts,
            'blocked_at' => $this->blocked_at?->toIso8601String(),
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->pluck('rol_name')->values()),
            'persona' => new PersonaResource($this->whenLoaded('persona')),
            'permisos' => $actor ? [
                'editar' => $actor->can('update', $this->resource),
                'editar_administrativo' => $actor->can('updateAdministrativo', $this->resource),
                'eliminar' => $actor->can('delete', $this->resource),
                'desbloquear' => $actor->can('unlock', $this->resource),
                'revocar_sesiones' => $actor->can('revokeSessions', $this->resource),
            ] : null,
        ];
    }
}
