<?php

namespace App\Http\Resources;

use App\Models\Persona;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Persona */
class PersonaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_persona,
            'nombres' => $this->nombres,
            'apellidos' => $this->apellidos,
            'nombre_completo' => $this->nombreCompleto(),
            'identificacion' => $this->identificacion,
            'fecha_nacimiento' => $this->fecha_nacimiento?->format('Y-m-d'),
            'usuario' => $this->whenLoaded('usuario', fn () => $this->usuario ? [
                'id' => $this->usuario->id_usuario,
                'user_name' => $this->usuario->user_name,
                'mail' => $this->usuario->mail,
                'status' => $this->usuario->status,
                'eliminado' => $this->usuario->deleted_at !== null,
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
