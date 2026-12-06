<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ServicioIndicadores;
use App\Services\ServicioMenu;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Endpoints de lectura para la navegacion: menu dinamico, bienvenida y dashboard. */
class PanelController extends Controller
{
    public function menu(Request $request, ServicioMenu $menu): JsonResponse
    {
        return response()->json([
            'data' => $menu->paraUsuario($request->user())->map(fn ($o) => [
                'id' => $o->id_opcion,
                'nombre' => $o->nombre_opcion,
                'ruta' => $o->ruta,
                'icono' => $o->icono,
            ])->values(),
        ]);
    }

    public function bienvenida(Request $request, ServicioIndicadores $indicadores): JsonResponse
    {
        $usuario = $request->user()->load('persona', 'roles');

        return response()->json([
            'data' => [
                'usuario' => [
                    'id' => $usuario->id_usuario,
                    'user_name' => $usuario->user_name,
                    'mail' => $usuario->mail,
                    'nombre_completo' => $usuario->persona->nombreCompleto(),
                    'identificacion' => $usuario->persona->identificacion,
                    'roles' => $usuario->roles->pluck('rol_name'),
                ],
                ...$indicadores->bienvenida($usuario, $request->attributes->get('sesion')->id_sesion),
            ],
        ]);
    }

    public function dashboard(Request $request, ServicioIndicadores $indicadores): JsonResponse
    {
        $dias = (int) ($request->validate(['dias' => ['nullable', 'integer', 'in:7,14,30']])['dias'] ?? 7);

        return response()->json(['data' => $indicadores->dashboard($dias)]);
    }
}
