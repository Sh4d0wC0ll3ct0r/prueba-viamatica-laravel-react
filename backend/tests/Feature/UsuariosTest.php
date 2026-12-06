<?php

namespace Tests\Feature;

use App\Models\Persona;
use App\Models\Usuario;
use Database\Factories\PersonaFactory;
use Database\Seeders\RolesYMenuSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Pruebas de integracion con PostgreSQL: duplicidad, correo, restricciones e indices. */
class UsuariosTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RolesYMenuSeeder::class;

    private function payload(array $persona = [], array $extra = []): array
    {
        static $n = 0;
        $n++;

        return [
            'user_name' => "Nuevo{$n}User",
            'password' => 'Segura#2026',
            'password_confirmation' => 'Segura#2026',
            'persona' => array_merge([
                'nombres' => 'Juan Alberto',
                'apellidos' => 'Piguave Loor',
                'identificacion' => PersonaFactory::identificacionValida(),
                'fecha_nacimiento' => '1990-01-15',
            ], $persona),
            ...$extra,
        ];
    }

    public function test_crea_usuario_con_correo_generado_y_sufijo_incremental_ante_colision(): void
    {
        $h = $this->comoUsuario($this->crearAdmin());

        $mails = collect(range(1, 3))->map(fn () => $this->postJson('/api/v1/usuarios', $this->payload(), $h)
            ->assertCreated()->json('data.mail'));

        $this->assertSame(['jpiguavel@mail.com', 'jpiguavel1@mail.com', 'jpiguavel2@mail.com'], $mails->all());
    }

    public function test_la_password_se_guarda_solo_como_hash(): void
    {
        $h = $this->comoUsuario($this->crearAdmin());
        $id = $this->postJson('/api/v1/usuarios', $this->payload(), $h)->assertCreated()
            ->assertJsonMissingPath('data.password')->json('data.id');

        $hash = DB::table('usuarios')->where('id_usuario', $id)->value('password');
        $this->assertNotSame('Segura#2026', $hash);
        $this->assertTrue(password_verify('Segura#2026', $hash));
    }

    public function test_rechaza_identificacion_y_usuario_duplicados(): void
    {
        $h = $this->comoUsuario($this->crearAdmin());
        $p = $this->payload(['identificacion' => '0912345678']);
        $this->postJson('/api/v1/usuarios', $p, $h)->assertCreated();

        // Misma identificacion
        $this->postJson('/api/v1/usuarios', $this->payload(['identificacion' => '0912345678']), $h)
            ->assertStatus(422)->assertJsonValidationErrors('persona.identificacion');

        // Mismo user_name con distinto uso de mayusculas
        $dup = $this->payload();
        $dup['user_name'] = strtoupper($p['user_name'][0]).strtolower(substr($p['user_name'], 1));
        $this->postJson('/api/v1/usuarios', $dup, $h)->assertStatus(422)->assertJsonValidationErrors('user_name');
    }

    public function test_una_persona_solo_puede_tener_una_cuenta(): void
    {
        $h = $this->comoUsuario($this->crearAdmin());
        $existente = $this->crearUsuario();

        $this->postJson('/api/v1/usuarios', [
            'user_name' => 'OtraCuenta1', 'password' => 'Segura#2026', 'password_confirmation' => 'Segura#2026',
            'id_persona' => $existente->id_persona,
        ], $h)->assertStatus(422)->assertJsonValidationErrors('id_persona');
    }

    public function test_crea_cuenta_para_persona_existente_sin_usuario(): void
    {
        $h = $this->comoUsuario($this->crearAdmin());
        $persona = Persona::factory()->create(['nombres' => 'Ana', 'apellidos' => 'Pérez']);

        $this->postJson('/api/v1/usuarios', [
            'user_name' => 'AnaPerez01', 'password' => 'Segura#2026', 'password_confirmation' => 'Segura#2026',
            'id_persona' => $persona->id_persona,
        ], $h)->assertCreated()->assertJsonPath('data.mail', 'aperez@mail.com');
    }

    public function test_validaciones_de_negocio_en_el_alta(): void
    {
        $h = $this->comoUsuario($this->crearAdmin());

        $this->postJson('/api/v1/usuarios', [
            'user_name' => 'corto', 'password' => 'sinmayus1', 'password_confirmation' => 'x',
            'persona' => ['nombres' => 'A1', 'apellidos' => '', 'identificacion' => '1111234567', 'fecha_nacimiento' => '2999-01-01'],
        ], $h)->assertStatus(422)->assertJsonValidationErrors([
            'user_name', 'password', 'persona.nombres', 'persona.apellidos', 'persona.identificacion', 'persona.fecha_nacimiento',
        ]);
    }

    public function test_restricciones_de_la_base_de_datos_como_defensa_en_profundidad(): void
    {
        // CHECK de identificacion (cuatro digitos iguales) aunque se salte la capa HTTP.
        $this->expectException(QueryException::class);
        DB::table('personas')->insert([
            'nombres' => 'X', 'apellidos' => 'Y', 'identificacion' => '1222234567', 'fecha_nacimiento' => '1990-01-01',
        ]);
    }

    public function test_funcion_almacenada_genera_sufijos_sin_confundir_bases_similares(): void
    {
        $this->crearUsuario(atributos: ['mail' => 'jperez@mail.com']);
        $this->crearUsuario(atributos: ['mail' => 'jperez7@mail.com']);
        $this->crearUsuario(atributos: ['mail' => 'jperezl@mail.com']); // otra base, no debe contar

        $this->assertSame('jperez8@mail.com', DB::selectOne("SELECT fn_generar_mail('jperez', 'mail.com') AS m")->m);
        $this->assertSame('jperezm@mail.com', DB::selectOne("SELECT fn_generar_mail('jperezm', 'mail.com') AS m")->m);
    }

    public function test_listado_con_filtros_orden_y_paginacion_en_servidor(): void
    {
        $admin = $this->crearAdmin();
        $h = $this->comoUsuario($admin);
        foreach (['Zoila', 'Ana', 'Marta'] as $nombre) {
            $this->crearUsuario(atributos: ['id_persona' => Persona::factory()->create(['nombres' => $nombre, 'apellidos' => 'Buscable Test'])]);
        }
        $this->crearUsuario()->forceFill(['status' => 'BLOQUEADO'])->save();

        $this->getJson('/api/v1/usuarios?buscar=buscable&orden=nombres&por_pagina=5', $h)
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.persona.nombres', 'Ana')
            ->assertJsonPath('data.2.persona.nombres', 'Zoila');

        $this->getJson('/api/v1/usuarios?status=BLOQUEADO', $h)->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/usuarios?rol=Administrador', $h)->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/usuarios?por_pagina=5&page=2', $h)->assertOk()->assertJsonPath('meta.current_page', 2);
        $this->getJson('/api/v1/usuarios?orden=password', $h)->assertStatus(422);
    }

    public function test_listado_sin_consultas_n_mas_1(): void
    {
        $admin = $this->crearAdmin();
        $h = $this->comoUsuario($admin);

        $contar = function () use ($h) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson('/api/v1/usuarios?por_pagina=50', $h)->assertOk();
            $n = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $n;
        };

        Usuario::factory()->count(3)->create();
        $con3 = $contar();
        Usuario::factory()->count(30)->create();
        $con33 = $contar();

        $this->assertSame($con3, $con33, 'El numero de consultas no debe crecer con el numero de filas');
    }
}
