<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use Database\Seeders\RolesYMenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermisosTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RolesYMenuSeeder::class;

    public function test_usuario_comun_solo_se_ve_a_si_mismo_en_el_listado(): void
    {
        $comun = $this->crearUsuario();
        $this->crearUsuario();
        $this->crearAdmin();

        $this->getJson('/api/v1/usuarios', $this->comoUsuario($comun))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $comun->id_usuario)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_usuario_comun_no_ve_ni_edita_a_otro_usuario(): void
    {
        $comun = $this->crearUsuario();
        $otro = $this->crearUsuario();
        $h = $this->comoUsuario($comun);

        $this->getJson("/api/v1/usuarios/{$otro->id_usuario}", $h)->assertStatus(403)->assertJson(['code' => 'FORBIDDEN']);
        $this->patchJson("/api/v1/usuarios/{$otro->id_usuario}", ['user_name' => 'Hackeado123'], $h)->assertStatus(403);
        $this->deleteJson("/api/v1/usuarios/{$otro->id_usuario}", [], $h)->assertStatus(403);
    }

    public function test_usuario_comun_edita_solo_sus_campos_permitidos(): void
    {
        $comun = $this->crearUsuario();
        $h = $this->comoUsuario($comun);

        $this->patchJson("/api/v1/usuarios/{$comun->id_usuario}", [
            'user_name' => 'NuevoNombre1',
            'persona' => ['nombres' => 'pedro   pablo'],
        ], $h)->assertOk()
            ->assertJsonPath('data.user_name', 'NuevoNombre1')
            ->assertJsonPath('data.persona.nombres', 'Pedro Pablo');

        // Campos administrativos: prohibidos para el propio usuario.
        $this->patchJson("/api/v1/usuarios/{$comun->id_usuario}", ['status' => 'ACTIVO', 'persona' => ['identificacion' => '1203574901']], $h)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status', 'persona.identificacion']);
    }

    public function test_cambio_de_clave_propia_exige_la_clave_actual(): void
    {
        $comun = $this->crearUsuario();
        $h = $this->comoUsuario($comun);

        $this->patchJson("/api/v1/usuarios/{$comun->id_usuario}", ['password' => 'Nueva#2027', 'password_confirmation' => 'Nueva#2027'], $h)
            ->assertStatus(422)->assertJsonValidationErrors('current_password');

        $this->patchJson("/api/v1/usuarios/{$comun->id_usuario}", [
            'password' => 'Nueva#2027', 'password_confirmation' => 'Nueva#2027', 'current_password' => self::PASSWORD,
        ], $h)->assertOk();

        $this->assertDatabaseHas('auditoria', ['entidad_id' => $comun->id_usuario, 'accion' => 'USUARIO_ACTUALIZADO']);
        $auditoria = Auditoria::where('entidad_id', $comun->id_usuario)->latest('id')->first();
        $this->assertSame('[REDACTADO]', $auditoria->cambios['password'], 'La auditoria no debe exponer secretos');
    }

    public function test_usuario_comun_no_accede_a_funciones_de_administrador(): void
    {
        $h = $this->comoUsuario($this->crearUsuario());

        $this->getJson('/api/v1/dashboard', $h)->assertStatus(403);
        $this->getJson('/api/v1/personas', $h)->assertStatus(403);
        $this->getJson('/api/v1/cargas-masivas', $h)->assertStatus(403);
        $this->postJson('/api/v1/usuarios', [], $h)->assertStatus(403);
    }

    public function test_admin_gestiona_usuarios_comunes(): void
    {
        $admin = $this->crearAdmin();
        $comun = $this->crearUsuario();
        $h = $this->comoUsuario($admin);

        $this->patchJson("/api/v1/usuarios/{$comun->id_usuario}", ['status' => 'INACTIVO'], $h)
            ->assertOk()->assertJsonPath('data.status', 'INACTIVO');

        $this->deleteJson("/api/v1/usuarios/{$comun->id_usuario}", [], $h)->assertNoContent();
        $this->assertSoftDeleted('usuarios', ['id_usuario' => $comun->id_usuario]);

        $this->postJson("/api/v1/usuarios/{$comun->id_usuario}/restaurar", [], $h)
            ->assertOk()->assertJsonPath('data.deleted_at', null);
    }

    public function test_admin_no_puede_modificar_a_otro_admin(): void
    {
        $admin = $this->crearAdmin();
        $otroAdmin = $this->crearAdmin();
        $h = $this->comoUsuario($admin);

        $this->patchJson("/api/v1/usuarios/{$otroAdmin->id_usuario}", ['user_name' => 'Cambiado123'], $h)->assertStatus(403);
        $this->deleteJson("/api/v1/usuarios/{$otroAdmin->id_usuario}", [], $h)->assertStatus(403);
        $this->postJson("/api/v1/usuarios/{$otroAdmin->id_usuario}/revocar-sesiones", [], $h)->assertStatus(403);
        $this->patchJson("/api/v1/personas/{$otroAdmin->id_persona}", ['nombres' => 'Otro'], $h)->assertStatus(403);

        // El recurso expone los permisos calculados por la policy.
        $this->getJson("/api/v1/usuarios/{$otroAdmin->id_usuario}", $h)
            ->assertOk()
            ->assertJsonPath('data.permisos.editar', false)
            ->assertJsonPath('data.permisos.eliminar', false);
    }

    public function test_admin_no_puede_eliminarse_a_si_mismo_ni_cambiar_su_estado(): void
    {
        $admin = $this->crearAdmin();
        $h = $this->comoUsuario($admin);

        $this->deleteJson("/api/v1/usuarios/{$admin->id_usuario}", [], $h)->assertStatus(403);
        $this->patchJson("/api/v1/usuarios/{$admin->id_usuario}", ['status' => 'INACTIVO'], $h)->assertStatus(422);
    }

    public function test_admin_revoca_la_sesion_de_un_usuario(): void
    {
        $admin = $this->crearAdmin();
        $comun = $this->crearUsuario();
        $tokenComun = $this->login($comun);

        $this->postJson("/api/v1/usuarios/{$comun->id_usuario}/revocar-sesiones", [], $this->comoUsuario($admin))
            ->assertOk()->assertJsonPath('data.revocadas', 1);

        $this->getJson('/api/v1/auth/me', ['Authorization' => "Bearer {$tokenComun}"])
            ->assertStatus(401)->assertJson(['code' => 'SESSION_REVOKED']);
    }

    public function test_menu_dinamico_segun_rol(): void
    {
        $rutasAdmin = collect($this->getJson('/api/v1/menu', $this->comoUsuario($this->crearAdmin()))->assertOk()->json('data'))->pluck('ruta');
        $rutasComun = collect($this->getJson('/api/v1/menu', $this->comoUsuario($this->crearUsuario()))->assertOk()->json('data'))->pluck('ruta');

        $this->assertEqualsCanonicalizing(['/bienvenida', '/dashboard', '/usuarios', '/carga-masiva'], $rutasAdmin->all());
        $this->assertEqualsCanonicalizing(['/bienvenida', '/usuarios'], $rutasComun->all());
    }
}
