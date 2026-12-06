<?php

namespace Tests\Feature;

use App\Enums\EstadoUsuario;
use Database\Seeders\RolesYMenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class BloqueoTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RolesYMenuSeeder::class;

    private function fallar(string $login): TestResponse
    {
        return $this->postJson('/api/v1/auth/login', ['login' => $login, 'password' => 'Incorrecta#9']);
    }

    public function test_bloquea_al_tercer_intento_fallido_consecutivo(): void
    {
        $u = $this->crearUsuario();

        $this->fallar($u->user_name)->assertStatus(401);
        $this->fallar($u->user_name)->assertStatus(401);
        $this->assertSame(EstadoUsuario::Activo, $u->fresh()->status);
        $this->assertSame(2, $u->fresh()->failed_attempts);

        $this->fallar($u->user_name)->assertStatus(401); // mismo mensaje: no revela el bloqueo

        $u->refresh();
        $this->assertSame(EstadoUsuario::Bloqueado, $u->status);
        $this->assertNotNull($u->blocked_at);
        $this->assertDatabaseHas('auditoria_accesos', ['id_usuario' => $u->id_usuario, 'evento' => 'CUENTA_BLOQUEADA']);
        $this->assertDatabaseHas('auditoria', ['entidad_id' => $u->id_usuario, 'accion' => 'BLOQUEO_AUTOMATICO']);

        // Aun con la clave correcta, la cuenta bloqueada no ingresa.
        $this->postJson('/api/v1/auth/login', ['login' => $u->user_name, 'password' => self::PASSWORD])
            ->assertStatus(423)->assertJson(['code' => 'ACCOUNT_LOCKED']);
    }

    public function test_un_login_exitoso_reinicia_el_contador(): void
    {
        $u = $this->crearUsuario();
        $this->fallar($u->user_name);
        $this->fallar($u->user_name);

        $r = $this->postJson('/api/v1/auth/login', ['login' => $u->user_name, 'password' => self::PASSWORD])->assertOk();
        $this->assertSame(0, $u->fresh()->failed_attempts);

        // La bienvenida informa los intentos fallidos previos a este ingreso.
        $this->getJson('/api/v1/bienvenida', ['Authorization' => 'Bearer '.$r->json('data.token')])
            ->assertOk()
            ->assertJsonPath('data.intentos_fallidos.antes_de_este_ingreso', 2)
            ->assertJsonPath('data.intentos_fallidos.ultimos_30_dias', 2);
    }

    public function test_administrador_desbloquea_y_el_usuario_vuelve_a_ingresar(): void
    {
        $admin = $this->crearAdmin();
        $u = $this->crearUsuario();
        foreach (range(1, 3) as $_) {
            $this->fallar($u->user_name);
        }

        $this->postJson("/api/v1/usuarios/{$u->id_usuario}/desbloquear", [], $this->comoUsuario($admin))
            ->assertOk()
            ->assertJsonPath('data.status', 'ACTIVO')
            ->assertJsonPath('data.failed_attempts', 0);

        $this->assertDatabaseHas('auditoria', ['id_actor' => $admin->id_usuario, 'accion' => 'USUARIO_DESBLOQUEADO', 'entidad_id' => $u->id_usuario]);
        $this->postJson('/api/v1/auth/login', ['login' => $u->user_name, 'password' => self::PASSWORD])->assertOk();
    }

    public function test_usuario_comun_no_puede_desbloquear(): void
    {
        $comun = $this->crearUsuario();
        $bloqueado = $this->crearUsuario();
        foreach (range(1, 3) as $_) {
            $this->fallar($bloqueado->user_name);
        }

        $this->postJson("/api/v1/usuarios/{$bloqueado->id_usuario}/desbloquear", [], $this->comoUsuario($comun))
            ->assertStatus(403);
    }

    public function test_cuenta_inactiva_no_puede_ingresar(): void
    {
        $u = $this->crearUsuario();
        $u->status = EstadoUsuario::Inactivo;
        $u->save();

        $this->postJson('/api/v1/auth/login', ['login' => $u->user_name, 'password' => self::PASSWORD])
            ->assertStatus(403)->assertJson(['code' => 'ACCOUNT_INACTIVE']);
    }
}
