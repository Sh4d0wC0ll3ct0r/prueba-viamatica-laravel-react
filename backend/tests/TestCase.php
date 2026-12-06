<?php

namespace Tests;

use App\Enums\Rol as RolEnum;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Factories\UsuarioFactory;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    protected const PASSWORD = UsuarioFactory::PASSWORD;

    /**
     * El RequestGuard cachea el usuario por instancia de aplicacion; en una prueba con
     * varias peticiones se olvida entre llamadas para simular peticiones HTTP independientes.
     */
    public function json($method, $uri, array $data = [], array $headers = [], $options = 0): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return parent::json($method, $uri, $data, $headers, $options);
    }

    protected function crearUsuario(RolEnum $rol = RolEnum::Usuario, array $atributos = []): Usuario
    {
        $usuario = Usuario::factory()->create($atributos);
        $usuario->roles()->attach(Rol::where('rol_name', $rol->value)->value('id_rol'));

        return $usuario->fresh(['persona', 'roles']);
    }

    protected function crearAdmin(array $atributos = []): Usuario
    {
        return $this->crearUsuario(RolEnum::Administrador, $atributos);
    }

    protected function login(Usuario $usuario, string $password = self::PASSWORD): string
    {
        $r = $this->postJson('/api/v1/auth/login', ['login' => $usuario->user_name, 'password' => $password]);
        $r->assertOk();

        return $r->json('data.token');
    }

    /** Autentica y devuelve los headers para las siguientes peticiones. */
    protected function comoUsuario(Usuario $usuario): array
    {
        return ['Authorization' => 'Bearer '.$this->login($usuario)];
    }
}
