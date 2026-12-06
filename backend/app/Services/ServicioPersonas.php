<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Persona;
use App\Models\Usuario;
use App\Support\NormalizadorTexto;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ServicioPersonas
{
    public const ORDENABLES = ['nombres', 'apellidos', 'identificacion', 'fecha_nacimiento', 'created_at'];

    public function __construct(private readonly Auditor $auditor) {}

    /** @param array<string, mixed> $filtros */
    public function listar(array $filtros): LengthAwarePaginator
    {
        $query = Persona::query()->with('usuario:id_usuario,id_persona,user_name,mail,status,deleted_at');

        if ($buscar = trim((string) ($filtros['buscar'] ?? ''))) {
            $like = '%'.addcslashes($buscar, '%_\\').'%';
            $query->where(fn ($q) => $q->whereRaw("(nombres || ' ' || apellidos) ILIKE ?", [$like])
                ->orWhere('identificacion', 'LIKE', addcslashes($buscar, '%_\\').'%'));
        }

        if (($filtros['sin_usuario'] ?? false)) {
            $query->whereDoesntHave('usuario');
        }

        $orden = $filtros['orden'] ?? 'apellidos';
        $columna = ltrim($orden, '-');
        $columna = in_array($columna, self::ORDENABLES, true) ? $columna : 'apellidos';

        return $query->orderBy($columna, str_starts_with($orden, '-') ? 'desc' : 'asc')
            ->orderBy('id_persona')
            ->paginate((int) ($filtros['por_pagina'] ?? 15))
            ->withQueryString();
    }

    /** @param array<string, mixed> $datos */
    public function crear(array $datos): Persona
    {
        $persona = Persona::create($this->normalizar($datos));
        $this->auditor->accion('PERSONA_CREADA', 'personas', $persona->id_persona, ['identificacion' => $persona->identificacion]);

        return $persona;
    }

    /** @param array<string, mixed> $datos */
    public function actualizar(Persona $persona, array $datos): Persona
    {
        $persona->fill($this->normalizar($datos))->save();
        if ($cambios = $this->auditor->diff($persona)) {
            $this->auditor->accion('PERSONA_ACTUALIZADA', 'personas', $persona->id_persona, $cambios);
        }

        return $persona->load('usuario');
    }

    public function eliminar(Persona $persona): void
    {
        DB::transaction(function () use ($persona) {
            if (Usuario::where('id_persona', $persona->id_persona)->exists()) {
                throw new BusinessRuleException('La persona tiene una cuenta de usuario activa; elimine primero el usuario.');
            }
            $persona->delete();
        });
        $this->auditor->accion('PERSONA_ELIMINADA', 'personas', $persona->id_persona);
    }

    /** @return array<string, mixed> */
    private function normalizar(array $d): array
    {
        foreach (['nombres', 'apellidos'] as $c) {
            if (isset($d[$c])) {
                $d[$c] = NormalizadorTexto::nombrePropio($d[$c]);
            }
        }

        return array_intersect_key($d, array_flip(['nombres', 'apellidos', 'identificacion', 'fecha_nacimiento']));
    }
}
