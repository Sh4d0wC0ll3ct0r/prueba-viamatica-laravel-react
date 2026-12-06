<?php

namespace App\Providers;

use App\Services\Auth\GestorSesiones;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Fuera de produccion, cualquier lazy loading (consulta N+1) lanza excepcion
        // y hace fallar las pruebas; tambien se prohiben atributos inexistentes.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Guard "api": token opaco Bearer validado contra la tabla sesiones.
        Auth::viaRequest('sesion-token', fn (Request $request) => $this->app->make(GestorSesiones::class)->resolver($request));

        $this->configurarRateLimiting();
    }

    private function configurarRateLimiting(): void
    {
        // Fuerza bruta: limite por (identificador + IP) y otro global por IP.
        // El limitador corre antes de la validacion: un 'login' no escalar (p. ej. un arreglo JSON)
        // no debe provocar un 500; se normaliza a cadena vacia y la validacion responde 422.
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(10)->by(Str::lower(is_scalar($request->input('login')) ? (string) $request->input('login') : '').'|'.$request->ip()),
            Limit::perMinute(30)->by('ip:'.$request->ip()),
        ]);

        RateLimiter::for('recuperacion', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        RateLimiter::for('carga-masiva', fn (Request $request) => Limit::perMinute(5)->by((string) $request->user()?->id_usuario));

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(240)->by((string) ($request->user()?->id_usuario ?: $request->ip())));
    }
}
