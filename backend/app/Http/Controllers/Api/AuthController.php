<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RestablecerPasswordRequest;
use App\Http\Requests\SolicitarRecuperacionRequest;
use App\Http\Resources\UsuarioResource;
use App\Services\Auth\ServicioAutenticacion;
use App\Services\Auth\ServicioRecuperacion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        private readonly ServicioAutenticacion $auth,
        private readonly ServicioRecuperacion $recuperacion,
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $r = $this->auth->login($request->validated('login'), $request->validated('password'), $request);
        $request->setUserResolver(fn () => $r['usuario']);

        return response()->json([
            'data' => [
                'token' => $r['token'],
                'token_type' => 'Bearer',
                'expira_en' => $r['sesion']->expira_en->toIso8601String(),
                'inactividad_minutos' => config('gestion.session.idle_minutes'),
                'usuario' => new UsuarioResource($r['usuario']),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->auth->logout($request->attributes->get('sesion'));

        return response()->json(['message' => 'Sesión cerrada correctamente.']);
    }

    public function me(Request $request): JsonResponse
    {
        $sesion = $request->attributes->get('sesion');

        return response()->json([
            'data' => [
                'usuario' => new UsuarioResource($request->user()->load(['persona', 'roles'])),
                'expira_en' => $sesion->expira_en->toIso8601String(),
                'inactividad_minutos' => config('gestion.session.idle_minutes'),
            ],
        ]);
    }

    public function solicitarRecuperacion(SolicitarRecuperacionRequest $request): JsonResponse
    {
        $this->recuperacion->solicitar($request->validated('email'));

        // Respuesta identica exista o no la cuenta (anti-enumeracion).
        return response()->json([
            'message' => 'Si el correo está registrado, recibirá un enlace para restablecer su contraseña.',
        ], 202);
    }

    public function restablecer(RestablecerPasswordRequest $request): JsonResponse
    {
        $this->recuperacion->restablecer(
            $request->validated('email'),
            $request->validated('token'),
            $request->validated('password'),
        );

        return response()->json(['message' => 'Contraseña actualizada. Ya puede iniciar sesión.']);
    }
}
