<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarPersonaRequest;
use App\Http\Resources\PersonaResource;
use App\Models\Persona;
use App\Services\ServicioPersonas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PersonaController extends Controller
{
    public function __construct(private readonly ServicioPersonas $servicio) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Persona::class);
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'sin_usuario' => ['nullable', 'boolean'],
            'orden' => ['nullable', 'string', 'max:30'],
            'por_pagina' => ['nullable', 'integer', 'min:5', 'max:100'],
        ]);

        return PersonaResource::collection($this->servicio->listar($filtros));
    }

    public function store(GuardarPersonaRequest $request): JsonResponse
    {
        Gate::authorize('create', Persona::class);

        return (new PersonaResource($this->servicio->crear($request->validated())))->response()->setStatusCode(201);
    }

    public function show(Persona $persona): PersonaResource
    {
        Gate::authorize('view', $persona);

        return new PersonaResource($persona->load('usuario'));
    }

    public function update(GuardarPersonaRequest $request, Persona $persona): PersonaResource
    {
        Gate::authorize('update', $persona);

        return new PersonaResource($this->servicio->actualizar($persona, $request->validated()));
    }

    public function destroy(Persona $persona): JsonResponse
    {
        Gate::authorize('delete', $persona);
        $this->servicio->eliminar($persona);

        return response()->json(null, 204);
    }
}
