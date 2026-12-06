<?php

namespace Tests\Feature;

use App\Mail\RecuperacionPasswordMail;
use Database\Seeders\RolesYMenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RecuperacionTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RolesYMenuSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->withoutDefer();
    }

    private function solicitarYCapturarToken(string $mail): string
    {
        $this->postJson('/api/v1/auth/recuperar', ['email' => $mail])->assertStatus(202);

        $token = null;
        Mail::assertSent(RecuperacionPasswordMail::class, function (RecuperacionPasswordMail $m) use (&$token) {
            parse_str((string) parse_url($m->url, PHP_URL_QUERY), $q);
            $token = $q['token'];

            return true;
        });

        return $token;
    }

    public function test_respuesta_identica_para_correo_existente_e_inexistente(): void
    {
        $u = $this->crearUsuario();

        $a = $this->postJson('/api/v1/auth/recuperar', ['email' => $u->mail]);
        $b = $this->postJson('/api/v1/auth/recuperar', ['email' => 'nadie@mail.com']);

        $a->assertStatus(202);
        $b->assertStatus(202);
        $this->assertSame($a->json(), $b->json());
        Mail::assertSentCount(1);
    }

    public function test_token_de_un_solo_uso_restablece_y_revoca_sesiones(): void
    {
        $u = $this->crearUsuario();
        $sesionVieja = $this->login($u);
        $token = $this->solicitarYCapturarToken($u->mail);

        $this->assertDatabaseMissing('tokens_recuperacion', ['token_hash' => $token]); // solo hash

        $datos = ['email' => $u->mail, 'token' => $token, 'password' => 'Renovada#1', 'password_confirmation' => 'Renovada#1'];
        $this->postJson('/api/v1/auth/restablecer', $datos)->assertOk();

        // Segundo uso del mismo token: rechazado.
        $this->postJson('/api/v1/auth/restablecer', $datos)->assertStatus(422)->assertJson(['code' => 'INVALID_RESET_TOKEN']);

        $this->getJson('/api/v1/auth/me', ['Authorization' => "Bearer {$sesionVieja}"])->assertStatus(401);
        $this->postJson('/api/v1/auth/login', ['login' => $u->user_name, 'password' => 'Renovada#1'])->assertOk();
    }

    public function test_token_expirado_es_rechazado(): void
    {
        $u = $this->crearUsuario();
        $token = $this->solicitarYCapturarToken($u->mail);

        $this->travel(config('gestion.reset_token_minutes') + 1)->minutes();

        $this->postJson('/api/v1/auth/restablecer', [
            'email' => $u->mail, 'token' => $token, 'password' => 'Renovada#1', 'password_confirmation' => 'Renovada#1',
        ])->assertStatus(422)->assertJson(['code' => 'INVALID_RESET_TOKEN']);
    }

    public function test_una_nueva_solicitud_invalida_el_token_anterior(): void
    {
        $u = $this->crearUsuario();
        $primero = $this->solicitarYCapturarToken($u->mail);
        Mail::fake();
        $this->solicitarYCapturarToken($u->mail);

        $this->postJson('/api/v1/auth/restablecer', [
            'email' => $u->mail, 'token' => $primero, 'password' => 'Renovada#1', 'password_confirmation' => 'Renovada#1',
        ])->assertStatus(422);
    }
}
