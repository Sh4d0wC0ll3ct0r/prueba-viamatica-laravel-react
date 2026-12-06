<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ActualizarUsuarioRequest;
use App\Http\Requests\CrearUsuarioRequest;
use App\Http\Requests\ListarUsuariosRequest;
use App\Http\Resources\UsuarioResource;
use App\Models\Usuario;
use App\Services\ServicioUsuarios;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class UsuarioController extends Controller
{
    public function __construct(private readonly ServicioUsuarios $servicio) {}

    public function index(ListarUsuariosRequest $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Usuario::class);

        return UsuarioResource::collection($this->servicio->listar($request->user(), $request->validated()));
    }

    public function store(CrearUsuarioRequest $request): JsonResponse
    {
        Gate::authorize('create', Usuario::class);

        $usuario = $this->servicio->crear($request->validated(), $request->user());

        return (new UsuarioResource($usuario))->response()->setStatusCode(201);
    }

    public function show(Usuario $usuario): UsuarioResource
    {
        Gate::authorize('view', $usuario);

        return new UsuarioResource($usuario->load(['persona', 'roles']));
    }

    public function update(ActualizarUsuarioRequest $request, Usuario $usuario): UsuarioResource
    {
        // Autorizacion: ActualizarUsuarioRequest::authorize() delega en UsuarioPolicy::update.
        return new UsuarioResource($this->servicio->actualizar($usuario, $request->validated(), $request->user()));
    }

    public function destroy(Request $request, Usuario $usuario): JsonResponse
    {
        Gate::authorize('delete', $usuario);
        $this->servicio->eliminar($usuario, $request->user());

        return response()->json(null, 204);
    }

    public function restore(Request $request, Usuario $usuario): UsuarioResource
    {
        Gate::authorize('restore', $usuario);

        return new UsuarioResource($this->servicio->restaurar($usuario, $request->user()));
    }

    public function unlock(Request $request, Usuario $usuario): UsuarioResource
    {
        Gate::authorize('unlock', $usuario);

        return new UsuarioResource($this->servicio->desbloquear($usuario, $request->user()));
    }

    public function revokeSessions(Request $request, Usuario $usuario): JsonResponse
    {
        Gate::authorize('revokeSessions', $usuario);
        $n = $this->servicio->revocarSesiones($usuario, $request->user());

        return response()->json(['message' => "Sesiones revocadas: {$n}.", 'data' => ['revocadas' => $n]]);
    }
}
