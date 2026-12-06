<?php

namespace App\Http\Resources;

use App\Models\CargaMasiva;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CargaMasiva */
class CargaMasivaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre_archivo' => $this->nombre_archivo,
            'hash_archivo' => $this->hash_archivo,
            'total_filas' => $this->total_filas,
            'creados' => $this->creados,
            'duplicados' => $this->duplicados,
            'errores' => $this->errores,
            'detalle' => $this->when($request->routeIs('cargas-masivas.store', 'cargas-masivas.show'), $this->detalle),
            'usuario' => $this->whenLoaded('usuario', fn () => $this->usuario?->user_name),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
