<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CargaMasivaController;
use App\Http\Controllers\Api\PanelController;
use App\Http\Controllers\Api\PersonaController;
use App\Http\Controllers\Api\UsuarioController;
use Illuminate\Support\Facades\Route;

/*
| API REST v1. Prefijo final: /api/v1
| Autenticacion: Authorization: Bearer <token> (guard "api", driver propio de sesiones).
*/

Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login')->name('auth.login');
    Route::post('recuperar', [AuthController::class, 'solicitarRecuperacion'])->middleware('throttle:recuperacion')->name('auth.recuperar');
    Route::post('restablecer', [AuthController::class, 'restablecer'])->middleware('throttle:recuperacion')->name('auth.restablecer');
});

Route::middleware(['auth:api', 'throttle:api'])->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
    Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');

    Route::get('menu', [PanelController::class, 'menu'])->name('menu');
    Route::get('bienvenida', [PanelController::class, 'bienvenida'])->name('bienvenida');

    // Autorizacion fina por policy (rol + propietario del recurso) dentro de cada accion.
    Route::apiResource('usuarios', UsuarioController::class)->parameters(['usuarios' => 'usuario']);
    Route::post('usuarios/{usuario}/restaurar', [UsuarioController::class, 'restore'])->withTrashed()->name('usuarios.restore');
    Route::post('usuarios/{usuario}/desbloquear', [UsuarioController::class, 'unlock'])->name('usuarios.unlock');
    Route::post('usuarios/{usuario}/revocar-sesiones', [UsuarioController::class, 'revokeSessions'])->name('usuarios.revoke-sessions');

    // Solo administradores (autorizacion gruesa por rol + policies).
    Route::middleware('rol:Administrador')->group(function () {
        Route::get('dashboard', [PanelController::class, 'dashboard'])->name('dashboard');
        Route::apiResource('personas', PersonaController::class);

        Route::get('cargas-masivas/plantilla', [CargaMasivaController::class, 'plantilla'])->name('cargas-masivas.plantilla');
        Route::get('cargas-masivas', [CargaMasivaController::class, 'index'])->name('cargas-masivas.index');
        Route::get('cargas-masivas/{carga}', [CargaMasivaController::class, 'show'])->name('cargas-masivas.show');
        Route::post('cargas-masivas', [CargaMasivaController::class, 'store'])->middleware('throttle:carga-masiva')->name('cargas-masivas.store');
    });
});
