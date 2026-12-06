<?php

namespace Tests\Feature;

use App\Models\Sesion;
use App\Models\Usuario;
use Database\Seeders\RolesYMenuSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * Concurrencia REAL: N procesos PHP independientes (cada uno con su propia conexion a
 * PostgreSQL) ejecutan la misma operacion en el mismo instante. No se usa RefreshDatabase
 * porque sus transacciones no serian visibles para los otros procesos.
 */
#[Group('concurrencia')]
class ConcurrenciaTest extends TestCase
{
    use DatabaseTruncation;

    private const PROCESOS = 6;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesYMenuSeeder::class);
    }

    protected function tearDown(): void
    {
        // Los datos confirmados por los workers no se revierten: se fuerza que la siguiente
        // prueba con RefreshDatabase reconstruya el esquema desde cero.
        RefreshDatabaseState::$migrated = false;
        parent::tearDown();
    }

    /** @return list<array<string, mixed>> */
    private function ejecutarEnParalelo(string $accion, ?string $userName = null): array
    {
        $barrera = microtime(true) + 4.0; // margen para que todos los procesos arranquen
        $env = [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'pgsql',
            'DB_DATABASE' => config('database.connections.pgsql.database'),
            'CACHE_STORE' => 'array',
            'MAIL_MAILER' => 'array',
            'BCRYPT_ROUNDS' => '4',
        ];

        $procesos = [];
        for ($i = 1; $i <= self::PROCESOS; $i++) {
            $p = new Process([PHP_BINARY, base_path('tests/Concurrencia/worker.php'), $accion, (string) $barrera, (string) $i, ...array_filter([$userName])], base_path(), $env, null, 60);
            $p->start();
            $procesos[] = $p;
        }

        return array_map(function (Process $p) {
            $p->wait();
            $salida = json_decode(trim($p->getOutput()), true);
            $this->assertIsArray($salida, 'Salida del worker: '.$p->getOutput().$p->getErrorOutput());

            return $salida;
        }, $procesos);
    }

    public function test_correo_unico_ante_altas_simultaneas_con_el_mismo_nombre(): void
    {
        $resultados = $this->ejecutarEnParalelo('crear');

        $this->assertCount(self::PROCESOS, array_filter($resultados, fn ($r) => $r['ok']), json_encode($resultados));
        $mails = array_column($resultados, 'mail');
        sort($mails);

        $esperados = ['jpiguavel@mail.com'];
        for ($i = 1; $i < self::PROCESOS; $i++) {
            $esperados[] = "jpiguavel{$i}@mail.com";
        }
        sort($esperados);

        $this->assertSame($esperados, $mails, 'Cada alta concurrente debe recibir un sufijo distinto');
    }

    public function test_una_sola_sesion_ante_logins_simultaneos(): void
    {
        $u = $this->crearUsuario();

        $resultados = $this->ejecutarEnParalelo('login', $u->user_name);

        $exitosos = array_filter($resultados, fn ($r) => $r['ok']);
        $rechazados = array_filter($resultados, fn ($r) => ($r['code'] ?? null) === 'SESSION_ALREADY_ACTIVE');

        $this->assertCount(1, $exitosos, json_encode($resultados));
        $this->assertCount(self::PROCESOS - 1, $rechazados, json_encode($resultados));
        $this->assertSame(1, Sesion::abiertas()->where('id_usuario', $u->id_usuario)->count());
        $this->assertTrue(Usuario::find($u->id_usuario)->session_active);
    }
}
