<?php

namespace App\Services\Importacion;

use App\Enums\Rol;
use App\Models\CargaMasiva;
use App\Models\Persona;
use App\Models\Usuario;
use App\Rules\IdentificacionRule;
use App\Rules\PasswordRule;
use App\Rules\UserNameRule;
use App\Services\Auditor;
use App\Services\ServicioUsuarios;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

/**
 * Carga masiva de usuarios comunes desde CSV/XLSX.
 *
 * Estrategia de persistencia:
 *  - Validacion fila por fila con las MISMAS reglas que la API.
 *  - Pre-carga en bloque (2 consultas) de identificaciones y usuarios existentes: sin N+1.
 *  - Cada fila valida se inserta en su propia transaccion (ServicioUsuarios::crear):
 *    un error en una fila no revierte las demas y el reporte indica fila y motivo.
 *  - Idempotencia: la identificacion es la clave natural. Si ya existe una cuenta para esa
 *    identificacion la fila se marca DUPLICADO y se omite, por lo que reprocesar el mismo
 *    archivo no crea registros repetidos.
 *  - Se registra cada carga (hash SHA-256 del archivo, totales y detalle de incidencias).
 */
class ImportadorUsuarios
{
    public function __construct(
        private readonly LectorHojaCalculo $lector,
        private readonly ServicioUsuarios $usuarios,
        private readonly Auditor $auditor,
    ) {}

    public function importar(UploadedFile $archivo, Usuario $actor): CargaMasiva
    {
        @set_time_limit(300);

        $filas = $this->lector->leer(
            $archivo->getRealPath(),
            $archivo->getClientOriginalExtension() ?: $archivo->extension(),
            config('gestion.bulk_import.max_rows'),
        );

        [$personasExistentes, $userNamesExistentes] = $this->precargar($filas);

        // Filas sin contrasena: se asigna un hash de un secreto aleatorio descartado
        // (cuenta sin clave utilizable; el usuario la define con "recuperar contrasena").
        // Se calcula una sola vez por carga: bcrypt por fila haria la carga muy lenta.
        $hashInutilizable = null;

        $vistosIdentificacion = [];
        $vistosUserName = [];
        $detalle = [];
        $creados = $duplicados = $errores = 0;

        foreach ($filas as ['fila' => $n, 'datos' => $d]) {
            $errs = $this->validar($d);
            $ident = $d['identificacion'] ?? '';
            $userLower = Str::lower($d['user_name'] ?? '');

            if (isset($vistosIdentificacion[$ident])) {
                $errs[] = "Identificación repetida en el archivo (fila {$vistosIdentificacion[$ident]}).";
            }
            if ($userLower !== '' && isset($vistosUserName[$userLower])) {
                $errs[] = "Nombre de usuario repetido en el archivo (fila {$vistosUserName[$userLower]}).";
            }
            $vistosIdentificacion[$ident] ??= $n;
            if ($userLower !== '') {
                $vistosUserName[$userLower] ??= $n;
            }

            $persona = $personasExistentes[$ident] ?? null;
            if ($errs === [] && $persona && $persona['tiene_usuario']) {
                $duplicados++;
                $detalle[] = ['fila' => $n, 'estado' => 'DUPLICADO', 'identificacion' => $ident, 'mensajes' => ['La identificación ya tiene una cuenta; fila omitida.']];

                continue;
            }
            if ($userLower !== '' && isset($userNamesExistentes[$userLower])) {
                $errs[] = 'El nombre de usuario ya está en uso.';
            }

            if ($errs !== []) {
                $errores++;
                $detalle[] = ['fila' => $n, 'estado' => 'ERROR', 'identificacion' => $ident, 'mensajes' => $errs];

                continue;
            }

            try {
                $password = ($d['password'] ?? '') !== ''
                    ? $d['password']
                    : ($hashInutilizable ??= Hash::make(Str::random(64)));

                $usuario = $this->usuarios->crear([
                    'user_name' => $d['user_name'],
                    'password' => $password,
                    'rol' => Rol::Usuario->value,
                    ...($persona ? ['id_persona' => $persona['id']] : ['persona' => [
                        'identificacion' => $ident,
                        'nombres' => $d['nombres'],
                        'apellidos' => $d['apellidos'],
                        'fecha_nacimiento' => $d['fecha_nacimiento'],
                    ]]),
                ], $actor, auditar: false);

                $creados++;
                $userNamesExistentes[$userLower] = true;
                $detalle[] = ['fila' => $n, 'estado' => 'CREADO', 'identificacion' => $ident, 'mail' => $usuario->mail];
            } catch (Throwable $e) {
                $errores++;
                report($e);
                $detalle[] = ['fila' => $n, 'estado' => 'ERROR', 'identificacion' => $ident, 'mensajes' => ['No se pudo guardar la fila (conflicto o dato inválido).']];
            }
        }

        $carga = CargaMasiva::create([
            'id_usuario' => $actor->id_usuario,
            'nombre_archivo' => Str::limit($archivo->getClientOriginalName(), 250),
            'hash_archivo' => hash_file('sha256', $archivo->getRealPath()),
            'total_filas' => count($filas),
            'creados' => $creados,
            'duplicados' => $duplicados,
            'errores' => $errores,
            'detalle' => $detalle,
        ]);

        $this->auditor->accion('CARGA_MASIVA', 'cargas_masivas', $carga->id, [
            'archivo' => $carga->nombre_archivo,
            'creados' => $creados, 'duplicados' => $duplicados, 'errores' => $errores,
        ], $actor);

        return $carga;
    }

    /** @return list<string> */
    private function validar(array $d): array
    {
        $v = Validator::make($d, [
            'identificacion' => ['required', new IdentificacionRule],
            'nombres' => ['required', 'string', 'max:60', 'regex:/^[\pL\s\'\-]+$/u'],
            'apellidos' => ['required', 'string', 'max:60', 'regex:/^[\pL\s\'\-]+$/u'],
            'fecha_nacimiento' => ['required', 'date_format:Y-m-d', 'before:today', 'after:1900-01-01'],
            'user_name' => ['required', new UserNameRule],
            'password' => ['nullable', new PasswordRule],
        ], [], [
            'fecha_nacimiento' => 'fecha de nacimiento',
        ]);

        return $v->errors()->all();
    }

    /**
     * Dos consultas para todo el archivo (en bloques de 1000 parametros).
     *
     * @return array{0: array<string, array{id: int, tiene_usuario: bool}>, 1: array<string, bool>}
     */
    private function precargar(array $filas): array
    {
        $idents = array_values(array_unique(array_filter(array_map(fn ($f) => $f['datos']['identificacion'] ?? '', $filas))));
        $users = array_values(array_unique(array_filter(array_map(fn ($f) => Str::lower($f['datos']['user_name'] ?? ''), $filas))));

        $personas = [];
        foreach (array_chunk($idents, 1000) as $bloque) {
            Persona::withTrashed()
                ->select('personas.id_persona', 'personas.identificacion')
                ->selectRaw('EXISTS (SELECT 1 FROM usuarios u WHERE u.id_persona = personas.id_persona) AS tiene_usuario')
                ->whereIn('identificacion', $bloque)
                ->toBase()->get()
                ->each(function ($p) use (&$personas) {
                    $personas[$p->identificacion] = ['id' => (int) $p->id_persona, 'tiene_usuario' => (bool) $p->tiene_usuario];
                });
        }

        $userNames = [];
        foreach (array_chunk($users, 1000) as $bloque) {
            $placeholders = implode(',', array_fill(0, count($bloque), '?'));
            Usuario::withTrashed()->whereRaw("lower(user_name) IN ({$placeholders})", $bloque)
                ->toBase()->pluck('user_name')
                ->each(function ($u) use (&$userNames) {
                    $userNames[Str::lower($u)] = true;
                });
        }

        return [$personas, $userNames];
    }
}
