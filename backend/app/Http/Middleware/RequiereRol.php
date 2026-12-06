<?php

namespace App\Http\Middleware;

use App\Enums\Rol;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Uso: ->middleware('rol:Administrador'). Autorizacion gruesa por rol en el servidor. */
class RequiereRol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $usuario = $request->user();

        foreach ($roles as $rol) {
            if ($usuario?->hasRole(Rol::from($rol))) {
                return $next($request);
            }
        }

        throw new AuthorizationException('No tiene permisos para acceder a este recurso.');
    }
}
