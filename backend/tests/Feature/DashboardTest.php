<?php

namespace Tests\Feature;

use Database\Seeders\RolesYMenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RolesYMenuSeeder::class;

    public function test_indicadores_calculados_en_el_servidor(): void
    {
        $admin = $this->crearAdmin();
        $comun = $this->crearUsuario();
        $this->postJson('/api/v1/auth/login', ['login' => $comun->user_name, 'password' => 'Mala#Clave1']);

        $r = $this->getJson('/api/v1/dashboard', $this->comoUsuario($admin))->assertOk();

        $r->assertJsonPath('data.cuentas.total', 2)
            ->assertJsonPath('data.cuentas.activas', 2)
            ->assertJsonPath('data.sesiones.activas', 1)
            ->assertJsonPath('data.intentos.fallidos_periodo', 1)
            ->assertJsonPath('data.intentos.exitosos_periodo', 1)
            ->assertJsonCount(7, 'data.serie_diaria')
            ->assertJsonPath('data.top_fallidos.0.user_name', $comun->user_name);
    }
}
