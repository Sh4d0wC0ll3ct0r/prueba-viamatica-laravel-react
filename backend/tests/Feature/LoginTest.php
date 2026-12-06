<?php

namespace Tests\Feature;

use App\Enums\EventoAcceso;
use App\Models\Sesion;
use Database\Seeders\RolesYMenuSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RolesYMenuSeeder::class;

    public function test_login_por_nombre_de_usuario_y_por_correo_sin_distinguir_mayusculas(): void
    {
        $u = $this->crearUsuario();

        $r = $this->postJson('/api/v1/auth/login', ['login' => strtolower($u->user_name), 'password' => self::PASSWORD]);
        $r->assertOk()->assertJsonStructure(['data' => ['token', 'token_type', 'expira_en', 'usuario' => ['id', 'mail', 'roles', 'persona']]]);
        $this->postJson('/api/v1/auth/logout', [], ['Authorization' => 'Bearer '.$r->json('data.token')])->assertOk();

        $this->postJson('/api/v1/auth/login', ['login' => strtoupper($u->mail), 'password' => self::PASSWORD])->assertOk();

        $this->assertDatabaseHas('auditoria_accesos', ['id_usuario' => $u->id_usuario, 'evento' => EventoAcceso::LoginExitoso->value, 'resultado' => 'EXITO']);
        $this->assertDatabaseHas('auditoria_accesos', ['id_usuario' => $u->id_usuario, 'evento' => EventoAcceso::Logout->value]);
    }

    public function test_el_token_se_guarda_solo_como_hash(): void
    {
        $u = $this->crearUsuario();
        $token = $this->login($u);

        $this->assertDatabaseMissing('sesiones', ['token_hash' => $token]);
        $this->assertDatabaseHas('sesiones', ['token_hash' => hash('sha256', $token), 'id_usuario' => $u->id_usuario]);
    }

    public function test_usuario_inexistente_y_clave_incorrecta_responden_igual(): void
    {
        $u = $this->crearUsuario();

        $a = $this->postJson('/api/v1/auth/login', ['login' => 'NoExiste123', 'password' => 'Cualquier#1']);
        $b = $this->postJson('/api/v1/auth/login', ['login' => $u->user_name, 'password' => 'Incorrecta#1']);

        $a->assertStatus(401)->assertJson(['code' => 'INVALID_CREDENTIALS']);
        $b->assertStatus(401);
        $this->assertSame($a->json(), $b->json(), 'La respuesta no debe permitir enumerar cuentas');
        $this->assertDatabaseHas('auditoria_accesos', ['identificador' => 'NoExiste123', 'evento' => 'LOGIN_FALLIDO', 'id_usuario' => null]);
    }

    public function test_solo_se_permite_una_sesion_activa(): void
    {
        $u = $this->crearUsuario();
        $token = $this->login($u);

        $this->postJson('/api/v1/auth/login', ['login' => $u->user_name, 'password' => self::PASSWORD])
            ->assertStatus(409)
            ->assertJson(['code' => 'SESSION_ALREADY_ACTIVE']);

        $this->assertSame(1, Sesion::abiertas()->where('id_usuario', $u->id_usuario)->count());
        $this->assertDatabaseHas('auditoria_accesos', ['id_usuario' => $u->id_usuario, 'evento' => EventoAcceso::LoginSesionActiva->value]);

        // Tras cerrar sesion puede ingresar de nuevo.
        $this->postJson('/api/v1/auth/logout', [], ['Authorization' => "Bearer {$token}"])->assertOk();
        $this->postJson('/api/v1/auth/login', ['login' => $u->user_name, 'password' => self::PASSWORD])->assertOk();
    }

    public function test_la_base_de_datos_impide_dos_sesiones_abiertas(): void
    {
        $u = $this->crearUsuario();
        $this->login($u);

        $this->expectException(UniqueConstraintViolationException::class);
        Sesion::create([
            'id_usuario' => $u->id_usuario, 'token_hash' => str_repeat('a', 64),
            'fecha_ingreso' => now(), 'ultima_actividad' => now(), 'expira_en' => now()->addHour(),
        ]);
    }

    public function test_sesion_expirada_por_inactividad_devuelve_401_y_libera_el_login(): void
    {
        $u = $this->crearUsuario();
        $token = $this->login($u);

        $this->travel(config('gestion.session.idle_minutes') + 1)->minutes();

        $this->getJson('/api/v1/auth/me', ['Authorization' => "Bearer {$token}"])
            ->assertStatus(401)->assertJson(['code' => 'SESSION_EXPIRED']);
        $this->assertDatabaseHas('sesiones', ['id_usuario' => $u->id_usuario, 'motivo_cierre' => 'EXPIRADA']);
        $this->assertFalse($u->fresh()->session_active);

        $this->postJson('/api/v1/auth/login', ['login' => $u->user_name, 'password' => self::PASSWORD])->assertOk();
    }

    public function test_sesion_vencida_no_bloquea_un_nuevo_login(): void
    {
        $u = $this->crearUsuario();
        $this->login($u);

        // Duracion absoluta superada, sin que nadie haya usado el token viejo.
        $this->travel(config('gestion.session.absolute_minutes') + 1)->minutes();

        $this->postJson('/api/v1/auth/login', ['login' => $u->user_name, 'password' => self::PASSWORD])->assertOk();
        $this->assertSame(1, Sesion::abiertas()->where('id_usuario', $u->id_usuario)->count());
    }

    public function test_actividad_renueva_la_ventana_de_inactividad(): void
    {
        $u = $this->crearUsuario();
        $headers = $this->comoUsuario($u);

        $this->travel(20)->minutes();
        $this->getJson('/api/v1/auth/me', $headers)->assertOk();
        $this->travel(20)->minutes();
        $this->getJson('/api/v1/auth/me', $headers)->assertOk();
    }

    public function test_token_invalido_o_ausente(): void
    {
        $this->getJson('/api/v1/auth/me')->assertStatus(401)->assertJson(['code' => 'UNAUTHENTICATED']);
        $this->getJson('/api/v1/auth/me', ['Authorization' => 'Bearer inventado'])->assertStatus(401);
    }

    public function test_validacion_del_formulario_de_login(): void
    {
        $this->postJson('/api/v1/auth/login', [])
            ->assertStatus(422)
            ->assertJson(['code' => 'VALIDATION_ERROR'])
            ->assertJsonValidationErrors(['login', 'password']);
    }

    public function test_login_no_escalar_responde_422_sin_traza(): void
    {
        $this->postJson('/api/v1/auth/login', ['login' => ['admin'], 'password' => 'x'])
            ->assertStatus(422)
            ->assertJson(['code' => 'VALIDATION_ERROR'])
            ->assertJsonValidationErrors(['login'])
            ->assertJsonMissingPath('trace')
            ->assertJsonMissingPath('exception');
    }

    public function test_rate_limit_de_login(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/auth/login', ['login' => 'Fuerza1234', 'password' => 'x']);
        }
        $this->postJson('/api/v1/auth/login', ['login' => 'Fuerza1234', 'password' => 'x'])
            ->assertStatus(429)->assertJson(['code' => 'TOO_MANY_REQUESTS']);
    }
}
