<?php

/**
 * Proceso trabajador para las pruebas de concurrencia (tests/Feature/ConcurrenciaTest.php).
 * Arranca Laravel, espera hasta un instante comun ("barrera") y ejecuta la accion para
 * que varios procesos compitan realmente por la misma fila/correo en PostgreSQL.
 *
 * Uso: php worker.php <crear|login> <barrera_unix_float> <indice> [user_name]
 */

use App\Exceptions\DomainException;
use App\Services\Auth\ServicioAutenticacion;
use App\Services\ServicioUsuarios;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[$_, $accion, $barrera, $indice] = $argv;
$userName = $argv[4] ?? null;

// Precalienta la conexion antes de la barrera para que todos arranquen a la vez.
DB::select('SELECT 1');
while (microtime(true) < (float) $barrera) {
    usleep(500);
}

try {
    if ($accion === 'crear') {
        $u = $app->make(ServicioUsuarios::class)->crear([
            'user_name' => 'Conc'.str_pad($indice, 4, '0', STR_PAD_LEFT).'User',
            'password' => 'Segura#2026',
            'persona' => [
                'nombres' => 'Juan Alberto',
                'apellidos' => 'Piguave Loor',
                'identificacion' => '09'.(12345670 + (int) $indice),
                'fecha_nacimiento' => '1990-01-01',
            ],
        ], auditar: false);
        echo json_encode(['ok' => true, 'mail' => $u->mail]);
    } else {
        $app->make(ServicioAutenticacion::class)->login($userName, 'Clave#2026', Request::create('/', 'POST', server: ['REMOTE_ADDR' => '10.0.0.'.$indice]));
        echo json_encode(['ok' => true]);
    }
} catch (DomainException $e) {
    echo json_encode(['ok' => false, 'code' => $e->errorCode()]);
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'code' => get_class($e), 'msg' => $e->getMessage()]);
}
